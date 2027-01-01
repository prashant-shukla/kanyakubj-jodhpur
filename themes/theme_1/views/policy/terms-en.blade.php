@php use App\Support\Site; @endphp
<p>These terms apply to everyone who uses this website or registers as a member of {{ Site::name() }} ("the Samaj"). By registering or paying a fee, you agree to them.</p>

<h2>Membership</h2>
<ul>
    <li>You must be at least 18 years old to register.</li>
    <li>The committee reviews every application and may accept or decline it. Registering on the website does not by itself make you a member.</li>
    <li>Your details must be true and up to date. Add details of family members only with their agreement, and children's details only if you are their parent or guardian.</li>
    <li>The membership card is for your use only. Its QR code shows whether the membership is valid at that moment.</li>
</ul>

<h2>Your account</h2>
<ul>
    <li>Change your first password when you log in for the first time, and do not share it with anyone.</li>
    <li>Tell us straight away if someone else has used your account or your mobile number has changed.</li>
</ul>

<h2>Membership fees</h2>
<ul>
    <li>The annual fee is ₹{{ number_format(Site::fee('annual')) }} and covers one year. The lifetime fee is ₹{{ number_format(Site::fee('lifetime')) }} and is paid once. The fee shown when you pay is the one that applies.</li>
    <li>Paid membership normally starts as soon as the payment is confirmed. Nothing is posted to you; the card and receipt can be downloaded from your account.</li>
    <li>An annual membership does not renew by itself, and we never take money automatically.</li>
    <li>Fees are non-refundable. See the <a href="{{ url('refund') }}">Refund Policy</a>.</li>
</ul>

<h2>Using the website</h2>
<p>You must not:</p>
<ul>
    <li>give false information or pretend to be someone else;</li>
    <li>send abusive, threatening, obscene or unwanted commercial messages;</li>
    <li>copy, publish or pass on other members' details, photos or phone numbers, or use them for marketing;</li>
    <li>upload photos or text that you have no right to use, or try to break into or disrupt the website.</li>
</ul>

@if (Site::has('matrimonial'))
<h2>Matrimonial section</h2>
<ul>
    <li>Add a candidate only with their agreement. A groom must be at least 21 years old and a bride at least 18.</li>
    <li>The committee looks at each profile before it is shown, but does not verify or guarantee the details. Families must make their own enquiries about identity, education, income, health and marital status before deciding.</li>
    <li>The Samaj is not a party to any marriage or agreement between families, and does not promise a match.</li>
</ul>
@endif

@if (Site::has('business'))
<h2>Business directory</h2>
<p>Members provide their own business details and are responsible for them. A listing is not a recommendation by the Samaj. Any purchase or service is between you and that business.</p>
@endif

<h2>Removing content and ending membership</h2>
<p>The committee may hide or remove content, or suspend or end a membership, if these terms or the rules of the Samaj are broken. You can ask us to close your account at any time.</p>

<h2>Our responsibility</h2>
<p>We try to keep the website correct and available, but cannot promise that it will always be free of errors or interruptions. As far as the law allows, the Samaj is not responsible for losses caused by information from members, dealings between members, or the website being unavailable.</p>

<h2>Changes and law</h2>
<p>We may change these terms. The date at the top shows the latest change. Indian law applies, and disputes are for the courts in Jodhpur, Rajasthan.</p>
