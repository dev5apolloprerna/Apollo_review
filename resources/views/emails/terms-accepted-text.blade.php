Hello {!! $name ?: 'there' !!}!

Thank you for accepting the {!! \App\Support\Brand::NAME !!} Terms & Conditions. This email is your confirmation and record of that acceptance.

Account: {!! $portal !!}{!! $company ? ' - '.$company : '' !!}
Name: {!! $name !!}
Email: {!! $email !!}
Accepted on: {!! $acceptedAt !!}
@if ($ip)IP address: {!! $ip !!}
@endif

@if ($policies)Documents accepted:
@foreach ($policies as $p)- {!! $p['title'] !!}{!! $p['version'] ? ' (version '.$p['version'].')' : '' !!}: {!! $p['url'] !!}
@endforeach
@endif

If you did not do this, please reply to this email or contact our support team.

Regards,
Team {!! \App\Support\Brand::NAME !!}
