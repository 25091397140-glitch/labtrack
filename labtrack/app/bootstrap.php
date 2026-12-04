<?php

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/helpers/functions.php';
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/Session.php';
require_once __DIR__ . '/core/Csrf.php';

require_once __DIR__ . '/interfaces/Authenticatable.php';
require_once __DIR__ . '/interfaces/CrudInterface.php';
require_once __DIR__ . '/models/User.php';
require_once __DIR__ . '/models/Admin.php';
require_once __DIR__ . '/models/Peminjam.php';
require_once __DIR__ . '/models/UserRepository.php';
require_once __DIR__ . '/models/BaseRepository.php';
require_once __DIR__ . '/models/KategoriRepository.php';
require_once __DIR__ . '/models/AlatRepository.php';
require_once __DIR__ . '/models/UnitRepository.php';
require_once __DIR__ . '/models/PeminjamanRepository.php';
require_once __DIR__ . '/models/PengembalianRepository.php';
require_once __DIR__ . '/models/LabStatus.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Guard.php';

Session::start();