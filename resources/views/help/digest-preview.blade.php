@use(App\Enums\Role)

<p>The monthly digest this person would get, built from this month's changes so far. Looking at it sends nothing to them.</p>
<p>The real one covers a whole month and goes out after the month ends. If nothing changed and nothing is coming up, the page says so and no email is sent.</p>
@if (auth()->user()->role === Role::Admin)
<p><strong>Send a test to me</strong> emails this preview to your own address only.</p>
@endif
