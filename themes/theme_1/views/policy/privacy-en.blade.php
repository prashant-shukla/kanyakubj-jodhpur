@php use App\Support\Site; @endphp
<p>This page explains what {{ Site::name() }} ("we") collects through this website, who can see it, and what you can ask us to do. We do not sell your details.</p>

<h2>What we collect</h2>
<ul>
    <li><b>Membership form:</b> name, photo, date of birth, father's name, gotra, aspad, occupation, blood group, addresses, phone numbers, email and the details of family members you add.</li>
    <li><b>Payments:</b> the amount, date, method and transaction number. Your card, UPI or bank details go to Cashfree, not to us.</li>
    <li><b>What you send:</b> messages to other members, contact forms, event replies, tributes and achievements.</li>
    @if (Site::has('matrimonial'))<li><b>Matrimonial profiles:</b> the candidate's details, photos, partner preferences, interests and short messages, and which profiles you open, save, hide or report.</li>@endif
    @if (Site::has('business'))<li><b>Business listings:</b> the business details, contact details and photo you enter.</li>@endif
    <li><b>Technical details:</b> your IP address and browser type, to keep you logged in and protect the website.</li>
</ul>

<h2>How we use it</h2>
<p>To review applications, run the membership, make cards and receipts, connect members with each other, send the alerts you chose, organise events and keep the website secure.</p>

<h2>Who can see it</h2>
<ul>
    <li><b>Everyone:</b> the name, photo, gotra, aspad and occupation of approved members.</li>
    <li><b>Approved members who log in:</b> also member ID, father's name, address, birthday without the year, and family details.</li>
    <li><b>Only with your permission:</b> phone numbers and blood group. If you offer to donate blood, members can see your blood group and mobile number. You can change these choices in your account.</li>
    <li><b>Anyone who scans your card:</b> your photo, name, member ID and whether the membership is valid.</li>
    @if (Site::has('matrimonial'))<li><b>Matrimonial profiles:</b> other paid members see the profile without surname, mobile number or date of birth. These are shared only after both families agree. Photos are shown earlier only if the family allows it. A family sees how many people opened or saved its profile, but not who. Families whose interest was accepted can download the biodata.</li>@endif
    @if (Site::has('business'))<li><b>Business listings:</b> everyone, including the phone number and email in the listing.</li>@endif
    <li><b>Tributes and achievements:</b> everyone, once the committee approves them.</li>
    <li><b>The committee's website administrators:</b> the details in the admin panel, as needed to run the Samaj.</li>
</ul>

<h2>Services we use</h2>
<ul>
    <li><b>Cashfree</b> handles online payments. It receives your member ID, mobile number and the amount.</li>
    <li><b>Our hosting, network and email providers</b> process data to run the website and deliver emails.</li>
    <li><b>Google</b> supplies the fonts, and its translation tool or maps where they are switched on. It receives your IP address.</li>
    @if (config('samaj.chatbot_id'))<li><b>NexaChat</b> runs the chat button. It receives what you type there, so please do not enter private details.</li>@endif
</ul>
<p>We may also share details when the law requires it.</p>

<h2>Cookies</h2>
<p>We use cookies to keep you logged in, protect forms and remember your language. Your browser also remembers the dark mode and text size you choose. We do not use advertising cookies.</p>

<h2>How long we keep it</h2>
<p>We keep your details while you are a member. When your account is deleted, your profile goes with it, including your listings and marriage profiles. Payment records are kept for the Samaj's accounts, and backups may hold older copies for some time.</p>

<h2>Your choices</h2>
<ul>
    <li>You can see your details, ask for corrections and download your form from your account.</li>
    <li>You can turn off email alerts in your account or from a link in any alert.</li>
    <li>You can ask us to delete your account, or details of a family member that someone added without agreement. Contact us below.</li>
</ul>

<h2>Security</h2>
<p>Passwords you choose are stored in a form that we cannot read, and access to the admin panel is limited. No website is completely secure, so please use a strong password and tell us if you notice a problem.</p>

<h2>Changes</h2>
<p>If we change this policy, we will update the date at the top. We will tell members about important changes.</p>
