@props(['status', 'label' => null])
@php
 $map = ['registered'=>'Registered','approved'=>'Approved','cancelled'=>'Cancelled','attended'=>'Attended','pending'=>'Pending','rejected'=>'Rejected','draft'=>'Draft','published'=>'Published','ongoing'=>'Ongoing','completed'=>'Completed','available'=>'Tersedia','maintenance'=>'Perawatan','unavailable'=>'Tidak Tersedia','scheduled'=>'Terjadwal','aktif'=>'Aktif','nonaktif'=>'Nonaktif'];
@endphp
<span class="badge b-{{ $status }}">{{ $label ?? ($map[$status] ?? ucfirst($status)) }}</span>
