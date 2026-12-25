<?php

namespace Database\Seeders;

use App\Models\PrivacyNotice;
use Illuminate\Database\Seeder;

/**
 * Seeds version 1.0 of the Privacy Notice. Existing versions are never overwritten, because accepted
 * consents point at them; to change the wording, add a new version and mark it active.
 */
class PrivacyNoticeSeeder extends Seeder
{
    public const VERSION = '1.0';

    public function run(): void
    {
        if (PrivacyNotice::where('version', self::VERSION)->exists()) {
            return;
        }

        $content = <<<'TXT'
1. Who we are
This Applicant Document Management System ("the System") is operated by the company's Human Resource (HR) office ("we", "us") to receive and manage applications for job positions.

2. Personal information we collect
- Account details: your e-mail address and password (stored only as a secure hash).
- Personal details you provide: name, birth date, gender, contact number, e-mail, address, municipality, province, educational attainment and eligibility.
- Application documents you upload, such as your application letter, Personal Data Sheet, diploma/transcript of records, clearances, certificates and other supporting documents.
- Technical data: the date, time, IP address and browser information recorded when you accept this notice and when you sign in.

3. Why we process your information
We process your information only to evaluate and administer your application for the position you select, to contact you about it, to verify the documents you submit, and to keep records required by law and company policy.

4. Who can access your information
Only authorised HR personnel can view your profile and documents. Your documents are stored in private storage and are never publicly accessible. We do not sell your personal information or share it with third parties, except where required by law or by a lawful order.

5. How long we keep it
We keep your information only for as long as needed for the recruitment process and for the retention period required by applicable law and company policy, after which it is securely deleted or anonymised.

6. How we protect it
We apply organisational, physical and technical safeguards, including access controls, encrypted two-factor secrets, private document storage and audited access to documents.

7. Your rights
Under the Data Privacy Act of 2012 (Republic Act No. 10173) you have the right to be informed, to access, to object, to rectify, to erase or block, to data portability, to be indemnified for damages, and to file a complaint with the National Privacy Commission. You may update your personal information and documents from your applicant account at any time while your chosen position is open.

8. Consent
By ticking the box on the registration form, you confirm that you have read and understood this Privacy Notice and you freely give your consent to the collection and processing of your personal information, including sensitive personal information contained in the documents you upload, for the purposes stated above. We record the date, time and version of this notice when you give your consent.

9. Contact
For questions or to exercise your rights, contact the HR office through the details provided in the job announcement.
TXT;

        PrivacyNotice::create([
            'version'      => self::VERSION,
            'title'        => 'Privacy Notice and Data Processing Consent',
            'content'      => $content,
            'content_hash' => PrivacyNotice::hashFor($content),
            'is_active'    => true,
            'effective_at' => now(),
        ]);
    }
}
