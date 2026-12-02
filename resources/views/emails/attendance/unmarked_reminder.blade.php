@extends('emails.layouts.email')
@section('content')
    <table role="presentation" border="0" cellpadding="0" cellspacing="0"
        style="border-collapse: separate; mso-table-lspace: 0pt; mso-table-rspace: 0pt; width: 100%;" width="100%">
        <tr>
            <td style="font-family: sans-serif; font-size: 14px; vertical-align: top;" valign="top">
                <p style="font-family: sans-serif; font-size: 16px; font-weight: bold; margin: 0; margin-bottom: 15px;">
                    Dear {{ $details['recipient_name'] }},
                </p>
                <p style="font-family: sans-serif; font-size: 14px; margin: 0; margin-bottom: 15px;">
                    You have not marked your attendance for <strong>{{ $details['date'] }}</strong>. Please mark it
                    at your earliest convenience.
                </p>
                <p style="font-family: sans-serif; font-size: 14px; margin: 15px 0 0;">
                    <a href="{{ $details['mark_url'] }}" style="color: #3498db;">Mark attendance</a>
                </p>
            </td>
        </tr>
    </table>
@stop
