<?php

return [
    'navigation' => [
        'super_admin' => [
            [
                'section' => 'Utama',
                'items' => [
                    ['route' => 'super.dashboard', 'active' => 'super.dashboard', 'icon' => 'bi-command', 'label' => 'Dashboard', 'mobile' => true],
                ],
            ],
            [
                'section' => 'Kelola',
                'items' => [
                    ['route' => 'super.campuses.index', 'active' => 'super.campuses.*', 'icon' => 'bi-buildings', 'label' => 'Kampus', 'badge' => 'pending', 'mobile' => true],
                    ['route' => 'super.admins.index', 'active' => 'super.admins.*', 'icon' => 'bi-person-gear', 'label' => 'Admin Kampus', 'mobile' => true],
                    ['route' => 'super.events.index', 'active' => 'super.events.*', 'icon' => 'bi-calendar2-event', 'label' => 'Semua Event', 'mobile' => true],
                    ['route' => 'super.categories.index', 'active' => 'super.categories.*', 'icon' => 'bi-tags', 'label' => 'Kategori Event', 'mobile' => true],
                    ['route' => 'super.reports.index', 'active' => 'super.reports.*', 'icon' => 'bi-bar-chart-line', 'label' => 'Laporan'],
                ],
            ],
            [
                'section' => 'Akun',
                'items' => [
                    ['route' => 'profile.edit', 'active' => 'profile.*', 'icon' => 'bi-sliders2', 'label' => 'Profil & Pengaturan'],
                ],
            ],
        ],
        'admin_kampus' => [
            [
                'section' => 'Utama',
                'items' => [
                    ['route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'icon' => 'bi-command', 'label' => 'Dashboard', 'mobile' => true],
                    ['route' => 'admin.calendar', 'active' => 'admin.calendar', 'icon' => 'bi-calendar3', 'label' => 'Kalender', 'mobile' => true],
                ],
            ],
            [
                'section' => 'Kelola',
                'items' => [
                    ['route' => 'admin.events.index', 'active' => 'admin.events.*', 'icon' => 'bi-calendar2-event', 'label' => 'Event', 'mobile' => true],
                    ['route' => 'admin.categories.index', 'active' => 'admin.categories.*', 'icon' => 'bi-tags', 'label' => 'Kategori', 'mobile' => true],
                    ['route' => 'admin.students.index', 'active' => 'admin.students.*', 'icon' => 'bi-mortarboard', 'label' => 'Mahasiswa', 'mobile' => true],
                    ['route' => 'admin.facilities.index', 'active' => 'admin.facilities.*', 'icon' => 'bi-buildings', 'label' => 'Fasilitas'],
                    ['route' => 'admin.schedules.index', 'active' => 'admin.schedules.*', 'icon' => 'bi-clock-history', 'label' => 'Jadwal Fasilitas'],
                    ['route' => 'admin.reports.index', 'active' => 'admin.reports.*', 'icon' => 'bi-bar-chart-line', 'label' => 'Laporan'],
                    ['route' => 'admin.campus.edit', 'active' => 'admin.campus.*', 'icon' => 'bi-bank', 'label' => 'Profil Kampus'],
                ],
            ],
            [
                'section' => 'Akun',
                'items' => [
                    ['route' => 'profile.edit', 'active' => 'profile.*', 'icon' => 'bi-sliders2', 'label' => 'Profil & Pengaturan'],
                ],
            ],
        ],
        'mahasiswa' => [
            [
                'section' => 'Utama',
                'items' => [
                    ['route' => 'student.dashboard', 'active' => 'student.dashboard', 'icon' => 'bi-command', 'label' => 'Dashboard', 'mobile' => true],
                    ['route' => 'student.events.index', 'active' => 'student.events.*', 'icon' => 'bi-calendar2-event', 'label' => 'Jelajahi Event', 'mobile' => true],
                    ['route' => 'student.registrations.index', 'active' => 'student.registrations.*', 'icon' => 'bi-ticket-perforated', 'label' => 'Pendaftaran Saya', 'mobile' => true],
                    ['route' => 'student.calendar', 'active' => 'student.calendar', 'icon' => 'bi-calendar3', 'label' => 'Kalender', 'mobile' => true],
                ],
            ],
            [
                'section' => 'Akun',
                'items' => [
                    ['route' => 'profile.edit', 'active' => 'profile.*', 'icon' => 'bi-sliders2', 'label' => 'Profil & Pengaturan'],
                ],
            ],
        ],
    ],
];
