<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/** Gate sementara 9C, bukan policy jabatan atau jalur deployment production. */
class PrintingDevelopment extends BaseConfig
{
    // Isi pada konfigurasi server lokal: printingdevelopment.accountIds = '12,34'.
    public string $accountIds = '';
}