<html dir="ltr" xmlns="http://www.w3.org/1999/xhtml" xmlns:o="urn:schemas-microsoft-com:office:office">

<head>
    <meta charset="UTF-8">
    <meta content="width=device-width, initial-scale=1" name="viewport">
    <meta name="x-apple-disable-message-reformatting">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta content="telephone=no" name="format-detection">
    <title>Contract {{ $status }}</title>
    <!--[if (mso 16)]>
    <style type="text/css">
    a {text-decoration: none;}
    </style>
    <![endif]-->
    <!--[if gte mso 9]><style>sup { font-size: 100% !important; }</style><![endif]-->
    <!--[if gte mso 9]>
    <noscript>
        <xml>
            <o:OfficeDocumentSettings>
                <o:AllowPNG></o:AllowPNG>
                <o:PixelsPerInch>96</o:PixelsPerInch>
            </o:OfficeDocumentSettings>
        </xml>
    </noscript>
    <![endif]-->
</head>

<body class="body" style="margin:0;padding:0;">
    <div dir="ltr" class="es-wrapper-color">
        <table width="100%" cellspacing="0" cellpadding="0" class="es-wrapper"
            style="font-family:Arial, Helvetica, sans-serif;color:#333333;">
            <tbody>
                <tr>
                    <td valign="top" style="background-color:#f5f4f1;padding:27px 10px 0;">

                        {{-- Content --}}
                        <table cellpadding="0" cellspacing="0" align="center" width="600" bgcolor="#ffffff"
                            style="width:100%;max-width:600px;background-color:#ffffff;">
                            <tbody>
                                <tr>
                                    <td align="center" style="padding:45px 40px;">
                                        <table cellpadding="0" cellspacing="0" width="100%">
                                            <tbody>
                                                <tr>
                                                    <td align="center" style="padding:10px 0;font-size:0;">
                                                        <img src="https://famacrm.cloud/images/fg.png" alt="Fama Group"
                                                            width="150" style="display:block;">
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td align="center" style="padding-bottom:10px;">
                                                        <h1 style="margin:10px 0;font-size:36px;line-height:100%;">
                                                            Contract {{ $status }}
                                                        </h1>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td align="center" style="padding:5px 0;line-height:150%;">
                                                        <p>
                                                            The contract related to
                                                            <strong>Project NO {{ $contractNumber }}</strong>
                                                            @if (!empty($companyName))
                                                                of <strong>{{ $companyName }}</strong>
                                                            @endif
                                                            has been
                                                            <strong style="color:{{ $status === 'Approved' ? '#28a745' : '#dc3545' }};">
                                                                {{ strtolower($status) }}
                                                            </strong>
                                                            by {{ $actionBy }}.
                                                        </p>
                                                    </td>
                                                </tr>
                                                @if (!empty($remarks))
                                                    <tr>
                                                        <td align="center" style="padding:5px 0;line-height:150%;">
                                                            <p><strong>Remarks:</strong> {{ $remarks }}</p>
                                                        </td>
                                                    </tr>
                                                @endif
                                                <tr>
                                                    <td align="center" style="padding:5px 0;line-height:150%;">
                                                        <p>Please click the button below to view the contract details.</p>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td align="center" style="padding:10px 0;">
                                                        <a href="{{ $contractUrl }}" target="_blank"
                                                            style="display:inline-block;padding:12px 30px;border-radius:6px;color:#ffffff;text-decoration:none;font-weight:bold;background:#baa360;background:linear-gradient(90deg, #baa360 0%, #d4bf7a 100%);">
                                                            VIEW CONTRACT
                                                        </a>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        {{-- Footer --}}
                        <table cellpadding="0" cellspacing="0" align="center" width="640"
                            style="width:100%;max-width:640px;">
                            <tbody>
                                <tr>
                                    <td align="center" style="padding:35px 20px 20px;">
                                        <a href="https://www.facebook.com/people/FAMA-Investment/61575045654644/"
                                            target="_blank" style="display:inline-block;padding:5px 15px;">
                                            <img src="https://famacrm.cloud/images/social-media/facebook.png"
                                                alt="Facebook" title="Facebook" width="32">
                                        </a>
                                        <a href="https://www.instagram.com/fama_investment/?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw%3D%3D#"
                                            target="_blank" style="display:inline-block;padding:5px 15px;">
                                            <img src="https://famacrm.cloud/images/social-media/insta.png"
                                                alt="Instagram" title="Instagram" width="32">
                                        </a>
                                        <a href="https://www.linkedin.com/company/fama-investments/" target="_blank"
                                            style="display:inline-block;padding:5px 15px;">
                                            <img src="https://famacrm.cloud/images/social-media/linkedin.png"
                                                alt="LinkedIn" title="LinkedIn" width="32">
                                        </a>

                                        <p style="margin:15px 0 5px;font-size:12px;">
                                            Fama Group &copy; {{ date('Y') }} Fama Group, Inc. All Rights Reserved.
                                        </p>
                                        <p style="margin:0;font-size:12px;">
                                            Office 106 - Makateb Building, Deira, Dubai
                                        </p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</body>

</html>