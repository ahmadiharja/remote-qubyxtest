@php($product = $productName ?? config('app.name', 'PerfectLum'))
{{ $product }} — Reset your password

We received a password reset request for your account.

Open the secure link below to set a new password (this link expires in 60 minutes):

{{ $url }}

If you did not request a password reset, no further action is required and you can safely ignore this email.

Best regards,
{{ $product }}
