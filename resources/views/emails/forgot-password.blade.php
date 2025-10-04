<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>CLIRDEC Facility Monitoring System - Password Reset Request</title>
    <style>
        :root {
            --clsu-dark-green: #005A00;
            --clsu-medium-green: #2E8B57;
            --clsu-gold: #FFC107;
            --clsu-dark-text: #212529;
            --clsu-light-text: #F8F9FA; 
        }

        body {
            font-family: 'Arial', sans-serif; 
            line-height: 1.7; 
            color: #333333; 
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
            -webkit-text-size-adjust: 100%;
            -ms-text-size-adjust: 100%;
            width: 100% !important;
        }
        table {
            border-collapse: collapse;
            mso-table-lspace: 0pt;
            mso-table-rspace: 0pt;
        }
        img {
            -ms-interpolation-mode: bicubic;
        }
        a {
            text-decoration: none;
        }

        .container {
            width: 100%;
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            padding: 0; 
            border-radius: 10px; 
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08); 
            overflow: hidden; 
        }
        .header {
            background-color: #005A00;
            color: #ffffff;
            padding: 20px;
            text-align: center;
            border-top-left-radius: 10px;
            border-top-right-radius: 10px;
        }
        .header h2 {
            margin: 0;
            font-size: 24px;
            font-weight: bold;
        }
        .content {
            padding: 30px 25px;
        }
        .content p {
            margin-bottom: 18px; 
            font-size: 15px; 
            color: #444444;
        }
        .button-container {
            text-align: center;
            margin: 30px 0;
        }
        .button {
            display: inline-block;
            padding: 15px 30px;
            font-size: 17px; 
            color: #ffffff !important; 
            background-color: #2E8B57; 
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            transition: background-color 0.3s ease;
            box-shadow: 0 4px 10px rgba(0, 90, 0, 0.3); 
            -webkit-border-radius: 8px;
            -moz-border-radius: 8px;
        }
        .button:hover {
            background-color: #FFC107 !important;
            color: #212529 !important; 
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            font-size: 0.85em; 
            color: #888888;
            border-top: 1px solid #eeeeee;
            padding-top: 25px; 
        }
        .security-note {
            margin-top: 25px; 
            padding: 20px; 
            background-color: #fcfcfc; 
            border-left: 5px solid #FFC107; 
            color: #555555;
            font-size: 0.95em;  
            border-radius: 5px;  
        }
        .security-note ul {
            padding-left: 20px; 
            margin-top: 10px;
        }
        .security-note li {
            margin-bottom: 8px;
        }
        .link-text {
            color: #2E8B57; 
            text-decoration: underline;
        }   
    </style>
</head>
<body>
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color: #f4f4f4;">
        <tr>
            <td align="center" style="padding: 20px 0;">
                <table class="container" role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="max-width: 600px;">
                    <!-- Header -->
                    <tr>
                        <td class="header">
                            <h2>CLIRDEC Facility Monitoring System</h2>
                        </td>
                    </tr>
                    <!-- Content -->
                    <tr>
                        <td class="content">
                            <p>Dear Valued User,</p>

                            <p>We received a request to reset the password for your account on the CLIRDEC Facility Monitoring System.</p>

                            <p>To proceed with resetting your password, please click on the secure link below:</p>

                            <div class="button-container">
                                <a href="{{ route('resetpassword', $token)}}" class="button">Reset My Password</a>
                            </div>

                            <p>This link is valid for the next <strong>60 minutes</strong> for security reasons. If you do not reset your password within this timeframe, you will need to submit another password reset request.</p>

                            <div class="security-note">
                                <p><strong>Important Security Information:</strong></p>
                                <ul>
                                    <li>If you did not request a password reset, please disregard this email. Your password will remain unchanged.</li>
                                    <li>Do not share this link with anyone.</li>
                                    <li>For your security, we recommend using a strong, unique password for your CLIRDEC Facility Monitoring System account that is different from passwords you use on other websites.</li>
                                </ul>
                            </div>

                            <p>Thank you for using the CLIRDEC Facility Monitoring System. We appreciate your continued support.</p>

                            <p>Sincerely,</p>
                        </td>
                    </tr>
                    <!-- Footer -->
                    <tr>
                        <td class="footer">
                            <p>The CLIRDEC Facility Monitoring System Team</p>
                            <p>Science City of Muñoz, Nueva Ecija, Philippines</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
