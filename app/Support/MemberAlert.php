<?php

namespace App\Support;

use App\Jobs\SendMemberAlert;
use App\Models\Business;
use App\Models\MatchInterest;
use App\Models\MatchProfile;
use App\Models\Member;
use App\Models\MemberUpdate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Traits\Localizable;

/**
 * Emails to members about their account, in their own language. They say what happened but leave the private
 * part (message text, phone numbers, candidates' surnames) on the site, behind the login.
 */
class MemberAlert
{
    use Localizable;

    /** Only the first unread message from one person is announced; see the caller. */
    public static function message(Member $to, Member $from): void
    {
        self::send($to, fn () => [
            'title' => __(':name ने आपको संदेश भेजा है', ['name' => $from->full_name]),
            'lines' => [__('संदेश पढ़ने और उत्तर देने के लिए लॉगिन करें।')],
            'button' => __('संदेश पढ़ें'),
            'path' => "/account/messages/{$from->id}",
        ]);
    }

    public static function numberAsked(Member $to, Member $from): void
    {
        self::send($to, fn () => [
            'title' => __(':name आपका मोबाइल नंबर देखना चाहते हैं', ['name' => $from->full_name]),
            'lines' => [__('आपकी अनुमति के बिना नंबर नहीं दिखेगा।')],
            'button' => __('उत्तर दें'),
            'path' => '/account/messages',
        ], "number:{$from->id}");
    }

    public static function numberShared(Member $to, Member $owner): void
    {
        self::send($to, fn () => [
            'title' => __(':name ने अपना मोबाइल नंबर आपके साथ साझा किया है', ['name' => $owner->full_name]),
            'lines' => [__('नंबर उनकी प्रोफ़ाइल पर दिखेगा।')],
            'button' => __('प्रोफ़ाइल देखें'),
            'path' => "/account/members/{$owner->id}",
        ], "shared:{$owner->id}");
    }

    public static function interest(MatchInterest $interest): void
    {
        self::send($interest->to->member, fn () => [
            'title' => __('एक परिवार ने विवाह के लिए रुचि भेजी है'),
            'lines' => [__(':name की प्रोफ़ाइल के लिए रुचि आई है।', ['name' => $interest->to->first_name]), __('स्वीकार करने पर ही दोनों परिवारों को एक-दूसरे का संपर्क दिखेगा।')],
            'button' => __('रुचि देखें'),
            'path' => '/account/matrimonial/mine',
        ], "interest:{$interest->from_id}:{$interest->to_id}");
    }

    public static function interestAccepted(MatchInterest $interest): void
    {
        self::send($interest->from->member, fn () => [
            'title' => __('आपकी रुचि स्वीकार हो गई है'),
            'lines' => [__(':name की प्रोफ़ाइल से भेजी गई रुचि स्वीकार हो गई है। अब दोनों परिवार एक-दूसरे का संपर्क देख सकते हैं।', ['name' => $interest->from->first_name])],
            'button' => __('संपर्क देखें'),
            'path' => "/account/matrimonial/{$interest->to_id}",
        ], "accepted:{$interest->from_id}:{$interest->to_id}");
    }

    public static function matchSuggestions(Member $member, int $count): void
    {
        self::send($member, fn () => [
            'title' => __('इस सप्ताह की विवाह प्रोफ़ाइल'),
            'lines' => [__('आपके परिवार की पसंद से मिलती नई या बदली हुई प्रोफ़ाइल: :count', ['count' => $count])],
            'button' => __('प्रोफ़ाइल देखें'),
            'path' => '/account/matrimonial?sort=new',
        ], 'suggestions');
    }

    public static function memberApproved(Member $member): void
    {
        self::send($member, fn () => [
            'title' => __('आपकी सदस्यता स्वीकृत हो गई है'),
            'lines' => [__('समिति ने आपका आवेदन स्वीकार कर लिया है। अब आप सदस्य सूची देख सकते हैं, संदेश भेज सकते हैं और अपना सदस्यता कार्ड डाउनलोड कर सकते हैं।')],
            'button' => __('मेरा खाता खोलें'),
            'path' => '/account',
        ]);
    }

    public static function updateDecided(MemberUpdate $update): void
    {
        $approved = $update->status === 'approved';
        self::send($update->member, fn () => [
            'title' => $approved ? __('समिति ने आपका बदलाव स्वीकार कर लिया है') : __('समिति ने आपका बदलाव स्वीकार नहीं किया'),
            'lines' => [$approved ? __('आपकी जानकारी बदल दी गई है।') : __('कारण').': '.$update->note],
            'button' => __('मेरा खाता खोलें'),
            'path' => '/account',
        ]);
    }

    public static function profileDecided(MatchProfile $profile): void
    {
        $approved = $profile->status === 'approved';
        self::send($profile->member, fn () => [
            'title' => $approved ? __('विवाह प्रोफ़ाइल स्वीकृत हो गई है') : __('विवाह प्रोफ़ाइल स्वीकृत नहीं हुई'),
            'lines' => $approved
                ? [__(':name की प्रोफ़ाइल अब दूसरे सशुल्क सदस्यों को दिख रही है।', ['name' => $profile->first_name])]
                : [__('कारण').': '.$profile->note, __('प्रोफ़ाइल ठीक करके आप उसे फिर भेज सकते हैं।')],
            'button' => __('मेरी प्रोफ़ाइल देखें'),
            'path' => '/account/matrimonial/mine',
        ]);
    }

    public static function businessDecided(Business $business): void
    {
        $approved = $business->status === 'approved';
        self::send($business->member, fn () => [
            'title' => $approved ? __('आपका व्यापार सूची में जुड़ गया है') : __('आपका व्यापार स्वीकृत नहीं हुआ'),
            'lines' => $approved
                ? [__(':name अब वेबसाइट पर सबको दिख रहा है।', ['name' => $business->name])]
                : [__('कारण').': '.$business->note, __('जानकारी ठीक करके आप उसे फिर भेज सकते हैं।')],
            'button' => $approved ? __('सूची में देखें') : __('मेरा व्यापार देखें'),
            'path' => $approved ? "/business/{$business->id}" : '/account/business',
        ]);
    }

    public static function renewal(Member $member, bool $ended): void
    {
        self::send($member, fn () => [
            'title' => $ended ? __('आपकी वार्षिक सदस्यता समाप्त हो गई है') : __('आपकी वार्षिक सदस्यता :date को समाप्त होगी', ['date' => Site::date($member->membership_until)]),
            'lines' => [$ended
                ? __(Site::has('matrimonial') ? 'सदस्यता :date तक थी। विवाह संबंध जैसी सुविधाएँ फिर से पाने के लिए नवीनीकरण करें।' : 'सदस्यता :date तक थी। सशुल्क सदस्यों की सुविधाएँ फिर से पाने के लिए नवीनीकरण करें।', ['date' => Site::date($member->membership_until)])
                : __('अभी नवीनीकरण करने पर नया वर्ष मौजूदा सदस्यता समाप्त होने के बाद शुरू होगा।')],
            'button' => __('नवीनीकरण करें'),
            'path' => '/account/membership',
        ]);
    }

    /**
     * Asks the owner of the address to confirm it. Anyone can type any address into the registration form, so the
     * email contains nothing they wrote and the number of emails is limited. False when the limit is reached.
     */
    public static function confirmEmail(Member $member): bool
    {
        $limits = ['confirm-email:'.sha1((string) $member->email) => 3, 'confirm-email-ip:'.request()->ip() => 20];
        foreach ($limits as $key => $most) {
            if (RateLimiter::tooManyAttempts($key, $most)) {
                return false;
            }
        }
        foreach (array_keys($limits) as $key) {
            RateLimiter::hit($key, 3600);
        }

        $text = (new self)->withLocale($member->lang, fn () => [
            'title' => __('अपने ईमेल की पुष्टि करें'),
            'lines' => [__('कान्यकुब्ज ब्राह्मण समाज की वेबसाइट पर यह ईमेल पता दिया गया है। सूचनाएँ पाने के लिए इसकी पुष्टि करें।'), __('यह लिंक 7 दिन तक चलेगा। अगर यह पता आपने नहीं दिया है, तो इस ईमेल पर ध्यान न दें।')],
            'button' => __('ईमेल की पुष्टि करें'),
        ]);
        SendMemberAlert::dispatch($member->id, $text, true)->afterCommit();

        return true;
    }

    /** An address on the live site. Not taken from the request, which a visitor could forge. */
    public static function site(string $path): string
    {
        return rtrim(config('app.url'), '/').$path;
    }

    /** A signed link that works without logging in, for this address only. */
    public static function link(Member $member, string $action): string
    {
        $data = ['id' => $member->id, 'action' => $action, 'for' => sha1((string) $member->email)];

        return self::site(URL::signedRoute('alerts', $data, $action === 'confirm' ? now()->addDays(7) : null, false)."&lang={$member->lang}");
    }

    /** The member a signed link belongs to. Null when it is changed, expired or for an older address. */
    public static function memberFrom(Request $request, int $id): ?Member
    {
        $member = URL::hasValidSignature($request, false, ['lang']) ? Member::find($id) : null;

        return $member?->email && hash_equals(sha1($member->email), (string) $request->query('for')) ? $member : null;
    }

    /** $once: send this at most once a day, so that asking and withdrawing in turns does not fill a mailbox. */
    private static function send(Member $member, callable $text, ?string $once = null): void
    {
        if (! $member->wantsAlerts() || ($once && ! RateLimiter::attempt("alert:{$member->id}:$once", 1, fn () => true, 86400))) {
            return;
        }

        SendMemberAlert::dispatch($member->id, (new self)->withLocale($member->lang, $text))->afterCommit();
    }
}
