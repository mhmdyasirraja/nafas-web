<?php

namespace App\Enums;

enum DashboardState: string
{
    case Normal = 'normal';            // online, sensor baik, ada pembacaan: tampil sesuai level
    case NoData = 'no_data';           // belum pernah ada pembacaan
    case Offline = 'offline';          // perangkat tidak mengirim data
    case SensorError = 'sensor_error'; // sensor melaporkan error
    case WarmingUp = 'warming_up';     // sensor memanaskan
}