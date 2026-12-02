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
                    @if ($details['role'] === 'approver')
                        The following {{ $details['module'] }} request(s) are still waiting for your approval:
                    @else
                        Your following {{ $details['module'] }} request(s) are still waiting for approval:
                    @endif
                </p>

                <table role="presentation" border="1" cellpadding="8" cellspacing="0"
                    style="border-collapse: separate; mso-table-lspace: 0pt; mso-table-rspace: 0pt; width: 100%; border: 1px solid #ddd;"
                    width="100%">
                    <tbody>
                        <tr style="background-color: #f2f2f2;">
                            <td style="font-family: sans-serif; font-size: 14px; font-weight: bold;">Request No</td>
                            <td style="font-family: sans-serif; font-size: 14px; font-weight: bold;">Employee</td>
                            <td style="font-family: sans-serif; font-size: 14px; font-weight: bold;">Details</td>
                        </tr>
                        @foreach ($details['items'] as $item)
                            <tr>
                                <td style="font-family: sans-serif; font-size: 14px; vertical-align: top;" valign="top">
                                    <a href="{{ $item['link'] }}" style="color: #3498db;">{{ $item['request_no'] }}</a>
                                </td>
                                <td style="font-family: sans-serif; font-size: 14px; vertical-align: top;" valign="top">
                                    {{ $item['employee_name'] }}
                                </td>
                                <td style="font-family: sans-serif; font-size: 14px; vertical-align: top;" valign="top">
                                    {{ $item['detail'] }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </td>
        </tr>
    </table>
@stop
