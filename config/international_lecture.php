<?php

return [
    'subjects' => [
        'Accounting & Finance',
        'Agriculture & Forestry',
        'Anatomy & Physiology',
        'Anthropology',
        'Archaeology',
        'Architecture & Built Environment',
        'Art & Design',
        'Astronomy',
        'Biological Sciences',
        'Business & Management Studies',
        'Chemistry',
        'Classics & Ancient History',
        'Communication & Media Studies',
        'Computer Science',
        'Cultural Studies',
        'Dentistry',
        'Development Studies',
        'Drama; Dance & Performing Arts',
        'Earth Sciences',
        'Economics & Econometrics',
        'Education',
        'Engineering - Aeronautical & Aerospace',
        'Engineering - Chemical',
        'Engineering - Civil & Structural',
        'Engineering - Electrical & Electronic',
        'Engineering - Mechanical & Manufacturing',
        'Engineering - Mineral & Mining',
        'Engineering - Other',
        'English Language & Literature',
        'Environmental Sciences',
        'European Studies',
        'Geography',
        'History',
        'History of: Art; Architecture; Design',
        'Hospitality & Leisure Management',
        'Law',
        'Library & Information Management',
        'Linguistics',
        'Marine Sciences',
        'Marketing',
        'Materials Science',
        'Mathematics',
        'Medicine',
        'Modern Languages',
        'Music',
        'Nursing',
        'Pharmacology',
        'Pharmacy',
        'Philosophy',
        'Physics',
        'Politics & International Studies',
        'Psychology',
        'Social Policy & Administration',
        'Social Work',
        'Sociology',
        'Sports-related Subjects',
        'Statistics & Operational Research',
        'Theology; Divinity & Religious Studies',
        'Veterinary Science',
        'Other',
    ],

    'activity_types' => [
        'Guest Lecture',
        'Visiting Professor',
        'International Seminar',
        'International Webinar',
        'Workshop',
        'Research Collaboration',
        'Joint Research',
        'Academic Exchange',
        'Teaching',
        'Research',
        'Publication',
        'Conference',
        'Other',
    ],

    'academic_designations' => [
        'President/Vice-Chancellor',
        'Vice-President/Deputy Vice-Chancellor',
        'Senior Administrator',
        'Head of Department',
        'Professor/Associate Professor',
        'Assistant Professor',
        'Senior Lecturer',
        'Lecturer',
        'Research Specialist',
        'Administrator/Functional Manager',
        'Research Assistant',
        'Teaching Assistant',
        'Admissions Officer',
        'Librarian/Library Assistant',
        'Other',
    ],

    'employer_designations' => [
        'CEO/President/Managing Director',
        'COO/CFO/CTO/CIO/CMO',
        'Director/Partner/Vice President',
        'Senior Human Resources/Recruitment',
        'Other Human Resources/Recruitment',
        'Manager/Executive',
        'Consultant/Advisor',
        'Coordinator/Officer',
        'Analyst/Specialist',
        'Assistant/Administrator',
        'Other',
    ],

    /*
    |--------------------------------------------------------------------------
    | Daftar Negara (Countries)
    |--------------------------------------------------------------------------
    | Standard comprehensive list of countries for international lecture & QS.
    */
    'countries' => [
        'Afghanistan', 'Albania', 'Algeria', 'Andorra', 'Angola', 'Antigua and Barbuda',
        'Argentina', 'Armenia', 'Australia', 'Austria', 'Azerbaijan', 'Bahamas',
        'Bahrain', 'Bangladesh', 'Barbados', 'Belarus', 'Belgium', 'Belize',
        'Benin', 'Bhutan', 'Bolivia', 'Bosnia and Herzegovina', 'Botswana',
        'Brazil', 'Brunei', 'Bulgaria', 'Burkina Faso', 'Burundi', 'Cabo Verde',
        'Cambodia', 'Cameroon', 'Canada', 'Central African Republic', 'Chad',
        'Chile', 'China', 'Colombia', 'Comoros', 'Congo', 'Costa Rica',
        'Croatia', 'Cuba', 'Cyprus', 'Czech Republic', 'Denmark', 'Djibouti',
        'Dominica', 'Dominican Republic', 'DR Congo', 'Ecuador', 'Egypt',
        'El Salvador', 'Equatorial Guinea', 'Eritrea', 'Estonia', 'Eswatini',
        'Ethiopia', 'Fiji', 'Finland', 'France', 'Gabon', 'Gambia', 'Georgia',
        'Germany', 'Ghana', 'Greece', 'Grenada', 'Guatemala', 'Guinea',
        'Guinea-Bissau', 'Guyana', 'Haiti', 'Honduras', 'Hong Kong', 'Hungary', 'Iceland',
        'India', 'Indonesia', 'Iran', 'Iraq', 'Ireland', 'Israel', 'Italy',
        'Ivory Coast', 'Jamaica', 'Japan', 'Jordan', 'Kazakhstan', 'Kenya',
        'Kiribati', 'Kosovo', 'Kuwait', 'Kyrgyzstan', 'Laos', 'Latvia', 'Lebanon',
        'Lesotho', 'Liberia', 'Libya', 'Liechtenstein', 'Lithuania',
        'Luxembourg', 'Macau', 'Madagascar', 'Malawi', 'Malaysia', 'Maldives', 'Mali',
        'Malta', 'Marshall Islands', 'Mauritania', 'Mauritius', 'Mexico',
        'Micronesia', 'Moldova', 'Monaco', 'Mongolia', 'Montenegro', 'Morocco',
        'Mozambique', 'Myanmar', 'Namibia', 'Nauru', 'Nepal', 'Netherlands',
        'New Zealand', 'Nicaragua', 'Niger', 'Nigeria', 'North Korea',
        'North Macedonia', 'Norway', 'Oman', 'Pakistan', 'Palau', 'Palestine',
        'Panama', 'Papua New Guinea', 'Paraguay', 'Peru', 'Philippines',
        'Poland', 'Portugal', 'Qatar', 'Romania', 'Russia', 'Rwanda',
        'Saint Kitts and Nevis', 'Saint Lucia', 'Saint Vincent and the Grenadines',
        'Samoa', 'San Marino', 'Sao Tome and Principe', 'Saudi Arabia', 'Senegal',
        'Serbia', 'Seychelles', 'Sierra Leone', 'Singapore', 'Slovakia',
        'Slovenia', 'Solomon Islands', 'Somalia', 'South Africa', 'South Korea',
        'South Sudan', 'Spain', 'Sri Lanka', 'Sudan', 'Suriname', 'Sweden',
        'Switzerland', 'Syria', 'Taiwan', 'Tajikistan', 'Tanzania', 'Thailand',
        'Timor-Leste', 'Togo', 'Tonga', 'Trinidad and Tobago', 'Tunisia',
        'Turkey', 'Turkmenistan', 'Tuvalu', 'Uganda', 'Ukraine',
        'United Arab Emirates', 'United Kingdom', 'United States', 'Uruguay',
        'Uzbekistan', 'Vanuatu', 'Vatican City', 'Venezuela', 'Vietnam',
        'Yemen', 'Zambia', 'Zimbabwe',
    ],

    /*
    |--------------------------------------------------------------------------
    | Pengiriman Email Massal
    |--------------------------------------------------------------------------
    | mailer                  : nama mailer khusus di config/mail.php agar
    |                           terpisah dari email default (Responden, dll).
    | daily_email_limit       : maksimal email yang boleh dikirim per hari.
    | email_dispatch_interval : jeda (detik) antar email di antrean agar
    |                           tidak membebani / diblokir server SMTP.
    */
    'mailer' => env('INTERNATIONAL_MAIL_MAILER', 'international_lecturer'),
    'daily_email_limit' => 300,
    'email_dispatch_interval' => 2,

    /*
    | Template teks untuk mode "Tulis Manual". Placeholder yang didukung:
    | {{nama}}, {{title}}, {{email}}, {{jabatan}}, {{universitas_asal}},
    | {{negara}}, {{subject_1}}, {{subject_2}}, {{fakultas}}, {{prodi}},
    | {{consent_link}}
    */
    'email_templates' => [
        'consent' => [
            'label' => 'QS Academic Survey Consent / Invitation',
            'subject' => 'Invitation to participate in the QS Academic Reputation Survey',
            'body' => "Dear {{nama}},\n\nWe are contacting you regarding participation in the QS Academic Reputation Survey.\n\nInstitution: {{universitas_asal}}\nSubject: {{subject_1}}\n\nPlease use the institution-approved QS consent/invitation wording and link for your survey cycle.\n\nRegards,\nUniversitas Negeri Jakarta",
        ],
        'reminder' => [
            'label' => 'Reminder - Consent QS Academic Respondent',
            'subject' => 'Gentle Reminder: QS Academic Respondent Consent - Universitas Negeri Jakarta',
            'body' => "Dear {{nama}},\n\nWe hope this message finds you well. This is a gentle reminder regarding our previous invitation to be listed as an Academic Respondent for Universitas Negeri Jakarta in the QS World University Rankings.\n\nIf you have not yet responded, kindly confirm your consent through the following link:\n{{consent_link}}\n\nThank you very much for your time and continued collaboration with Universitas Negeri Jakarta.\n\nKind regards,\nUniversitas Negeri Jakarta",
        ],
        'thank_you' => [
            'label' => 'Thank You - Kolaborasi Akademik',
            'subject' => 'Thank You for Your Collaboration with Universitas Negeri Jakarta',
            'body' => "Dear {{nama}},\n\nOn behalf of Universitas Negeri Jakarta, we would like to express our sincere gratitude for your valuable academic collaboration with {{prodi}}.\n\nYour contribution from {{universitas_asal}}, {{negara}}, means a great deal to our academic community, and we look forward to continuing our partnership in the future.\n\nWarm regards,\nUniversitas Negeri Jakarta",
        ],
    ],
];
