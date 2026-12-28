@use(App\Enums\Role)

<p>One vendor: its contact details, what we have asked about post-quantum plans, who is kept informed, and our items tied to it.</p>
<ul>
<li><strong>Questionnaire rounds:</strong> each request to the vendor, its dates, answer and attached reply. Status runs from Not sent through Sent, Acknowledged and Answered to Closed, or Follow-up needed.</li>
<li><strong>Stakeholders:</strong> they get the vendor's alerts and monthly digest.</li>
</ul>
@if (in_array(auth()->user()->role, [Role::Admin, Role::Editor], true))
<p>Add a round, update its status and attach the reply. The tracker does not send the questionnaire: send it yourself and record it here.</p>
<p><strong>Retire</strong> a vendor with no active items. <strong>Merge</strong> a duplicate into the right one: its items and rounds move, and it is retired.</p>
@endif
