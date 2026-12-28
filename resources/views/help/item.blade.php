@use(App\Enums\Role)

<p>Everything known about one certificate or use of encryption.</p>
<ul>
<li><strong>PQ hybrid key exchange:</strong> the main answer. Yes means a post-quantum key exchange is already offered.</li>
<li><strong>Vendor-run and Who can change it:</strong> whether the fix is ours or a vendor's.</li>
<li><strong>Data secrecy lifetime:</strong> how many years the data must stay private. Longer means more urgent.</li>
<li><strong>Cert fields:</strong> facts about the certificate, usually filled in by a scan. Cert chain trusted says whether the scanning computer trusted it.</li>
<li><strong>Scan error:</strong> the last scan could not check it.</li>
<li><strong>First seen:</strong> when it entered the inventory.</li>
<li><strong>History:</strong> who changed what, and when.</li>
</ul>
@if (in_array(auth()->user()->role, [Role::Admin, Role::Editor], true))
<p>Edit any field and select Save changes. Risk accepted needs remediation notes saying why. Assign stakeholders so the right people get email. Retire item when it is no longer in use; you can restore it.</p>
@endif
@if (auth()->user()->role === Role::Admin)
<p><strong>Publish</strong> shows the item in the Published view.</p>
@endif
