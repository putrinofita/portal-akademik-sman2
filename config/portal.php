<?php

return [
    'school_name' => env('PORTAL_SCHOOL_NAME', 'SMAN 2 Kraksaan'),
    'demo_mode' => (bool) env('PORTAL_DEMO_MODE', env('APP_ENV', 'production') !== 'production'),
    'headmaster_sla_hours' => (int) env('PORTAL_HEADMASTER_SLA_HOURS', 48),
    'demo_user_password' => env('DEMO_USER_PASSWORD', 'password'),
    'activity_required_documents' => [
        'invitation_letter' => 'Surat Undangan / Rekomendasi Kegiatan',
        'student_card' => 'Kartu Pelajar / Bukti Identitas Siswa',
        'parent_consent' => 'Surat Izin Orang Tua / Wali',
    ],
];
