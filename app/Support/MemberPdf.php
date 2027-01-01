<?php

namespace App\Support;

use App\Models\MatchProfile;
use App\Models\Member;
use App\Models\MemberPayment;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;

/** The filled membership form as a PDF. mPDF is used because it joins Devanagari letters correctly. */
class MemberPdf
{
    public static function download(Member $member): Response
    {
        return self::render('pdf.member', $member, $member->member_no, ['format' => 'A4', 'margin_top' => 14, 'margin_bottom' => 18]);
    }

    /** A membership card in the size of a bank card. */
    public static function card(Member $member): Response
    {
        return self::render('pdf.card', $member, "{$member->member_no}-card", [
            'format' => [86, 54], 'margin_left' => 0, 'margin_right' => 0, 'margin_top' => 0, 'margin_bottom' => 0, 'margin_header' => 0, 'margin_footer' => 0,
        ]);
    }

    public static function receipt(MemberPayment $payment): Response
    {
        return self::render('pdf.receipt', $payment->member, "receipt-{$payment->order_id}", ['format' => 'A5-L'], ['payment' => $payment]);
    }

    /** A candidate's biodata to share with relatives. */
    public static function biodata(MatchProfile $profile, array $private, bool $withPhoto): Response
    {
        $path = $withPhoto && $profile->photo && Storage::disk('local')->exists($profile->photo) ? Storage::disk('local')->path($profile->photo) : null;

        return self::render('pdf.biodata', $profile->member, "biodata-{$profile->id}", ['format' => 'A4', 'margin_top' => 14, 'margin_bottom' => 18], [
            'profile' => $profile, 'private' => $private, 'photo' => $path, 'title' => __('विवाह परिचय').': '.$profile->full_name,
        ]);
    }

    /** The logo on the site colour, because mPDF paints the clear parts of a WebP black. Null when the file is not a photo format. */
    private static function logo(): ?string
    {
        $uploaded = setting('community.logo');
        $path = $uploaded && Storage::disk('public')->exists($uploaded) ? Storage::disk('public')->path($uploaded) : public_path('theme_1/img/logo.webp');
        $logo = @imagecreatefromstring((string) file_get_contents($path));

        if (! $logo) {
            return null;
        }

        [$width, $height] = [imagesx($logo), imagesy($logo)];
        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, (int) hexdec(ltrim(Site::color('primary'), '#')));
        imagecopy($canvas, $logo, 0, 0, 0, 0, $width, $height);
        ob_start();
        imagepng($canvas);

        return ob_get_clean();
    }

    /** The photo as a 4:5 portrait, keeping the top, where faces are. Null when it cannot be read. */
    private static function crop(string $path): ?string
    {
        $photo = @imagecreatefromstring((string) file_get_contents($path));

        if (! $photo) {
            return null;
        }

        [$width, $height] = [imagesx($photo), imagesy($photo)];
        $w = (int) min($width, $height * 4 / 5);
        $h = (int) min($height, $width * 5 / 4);
        $canvas = imagecreatetruecolor(480, 600);
        imagefill($canvas, 0, 0, 0xFFFFFF);
        imagecopyresampled($canvas, $photo, 0, 0, intdiv($width - $w, 2), intdiv($height - $h, 5), 480, 600, $w, $h);
        ob_start();
        imagejpeg($canvas, null, 88);

        return ob_get_clean();
    }

    private static function render(string $view, Member $member, string $file, array $page, array $data = []): Response
    {
        $photo = match (true) {
            array_key_exists('photo', $data) => $data['photo'],
            $member->avatar && Storage::disk('public')->exists($member->avatar) => Storage::disk('public')->path($member->avatar),
            default => null,
        };

        $pdf = new Mpdf([
            ...$page,
            'tempDir' => storage_path('framework/cache/mpdf'),
            'default_font' => 'freesans',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);
        $pdf->SetTitle($data['title'] ?? "{$member->member_no} {$member->full_name}");
        $pdf->imageVars['logo'] = self::logo();
        $pdf->imageVars['photo'] = $photo ? self::crop($photo) : null;
        $pdf->WriteHTML(view($view, [...$data, ...compact('member', 'photo'), 'logo' => $pdf->imageVars['logo'] !== null, 'cropped' => $pdf->imageVars['photo'] !== null])->render());

        return response($pdf->Output('', 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"$file.pdf\"",
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
