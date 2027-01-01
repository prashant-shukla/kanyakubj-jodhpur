<?php

namespace App\Support;

use App\Models\Member;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;

/** The filled membership form as a PDF. mPDF is used because it joins Devanagari letters correctly. */
class MemberPdf
{
    public static function download(Member $member): Response
    {
        $photo = $member->avatar && Storage::disk('public')->exists($member->avatar)
            ? Storage::disk('public')->path($member->avatar)
            : null;

        $pdf = new Mpdf([
            'format' => 'A4',
            'tempDir' => storage_path('framework/cache/mpdf'),
            'default_font' => 'freesans',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'margin_top' => 14,
            'margin_bottom' => 18,
        ]);
        $pdf->SetTitle("{$member->member_no} {$member->full_name}");
        $pdf->WriteHTML(view('pdf.member', compact('member', 'photo'))->render());

        return response($pdf->Output('', 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$member->member_no}.pdf\"",
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
