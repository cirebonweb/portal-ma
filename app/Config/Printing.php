<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Printing extends BaseConfig
{
    // Default deny potongan normal sebelum Settings diisi; fixture lokal bukan policy resmi.
    public string $diskonMaksPersen = '0';

    public string $namaPerusahaan = 'Mulyatama Abadi';
    public string $alamatPerusahaan = '';
    public string $kontakPerusahaan = '';
    public string $ketentuanNota = '';
}