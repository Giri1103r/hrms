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
                    {{ $details['module'] }} request <strong>{{ $details['request_no'] }}</strong> for
                    <strong>{{ $details['employee_name'] }}</strong> has been
                    <strong style="color: {{ $details['decision'] === 'Approved' ? '#2e7d32' : '#c62828' }};">{{ strtolower($details['decision']) }}</strong>
                    by {{ $details['acted_by'] }}.
                </p>

                <table role="presentation" border="1" cellpadding="8" cellspacing="0"
                    style="border-collapse: separate; mso-table-lspace: 0pt; mso-table-rspace: 0pt; width: 100%; border: 1px solid #ddd;"
                    width="100%">
                    <tbody>
                        <tr style="background-color: #f2f2f2;">
                            <td colspan="2" align="center"
                                style="font-family: sans-serif; font-size: 14px; font-weight: bold; vertical-align: top;"
                                valign="top">
                                {{ $details['module'] }} Details
                            </td>
                        </tr>
                        @foreach ($details['rows'] as $row)
                            <tr>
                                <td style="font-family: sans-serif; font-size: 14px; font-weight: bold; vertical-align: top; width: 40%;"
                                    valign="top">
                                    {{ $row['label'] }}:
                                </td>
                                <td style="font-family: sans-serif; font-size: 14px; vertical-align: top;" valign="top">
                                    {{ $row['value'] }}
                                </td>
                            </tr>
                        @endforeach
                        @if (!empty($details['remarks']))
                            <tr>
                                <td style="font-family: sans-serif; font-size: 14px; font-weight: bold; vertical-align: top;"
                                    valign="top">
                                    Remarks:
                                </td>
                                <td style="font-family: sans-serif; font-size: 14px; vertical-align: top;" valign="top">
                                    {{ $details['remarks'] }}
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>

                @if (!empty($details['view_url']))
                    <p style="font-family: sans-serif; font-size: 14px; margin: 15px 0 0;">
                        <a href="{{ $details['view_url'] }}" style="color: #3498db;">View request</a>
                    </p>
                @endif
            </td>
        </tr>
    </table>
@stop
