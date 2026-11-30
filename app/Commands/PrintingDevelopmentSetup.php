<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Shield\Entities\User;

/** Penyiapan lokal eksplisit; bukan seeder akun operasional atau perubahan matriks izin. */
class PrintingDevelopmentSetup extends BaseCommand
{
    protected $group = 'Printing';
    protected $name = 'printing:development-setup';
    protected $description = 'Seed master dummy dan siapkan akun UAT lokal pada database portal_ma development.';

    public function run(array $params)
    {
        $db = db_connect();
        $target = $db->query('SELECT DATABASE() AS nama')->getRow()->nama;
        if (ENVIRONMENT !== 'development' || $target !== 'portal_ma') throw new \RuntimeException('Penyiapan hanya untuk environment development dan database aktual portal_ma.');
        $envPath = ROOTPATH . '.env';
        if (!is_file($envPath) || !is_writable($envPath)) throw new \RuntimeException('.env lokal harus tersedia dan writable.');
        (new \App\Database\Seeds\PrintingMasterDevelopmentSeeder(config('Database'), $db))->run();
        $credentialPath = ROOTPATH . 'build' . DIRECTORY_SEPARATOR . 'printing-uat-local.json';
        $accounts = [];
        if (is_file($credentialPath)) {
            $accounts = json_decode(file_get_contents($credentialPath), true, 16, JSON_THROW_ON_ERROR);
            if (!is_array($accounts) || count($accounts) !== 2) throw new \RuntimeException('File kredensial UAT tidak valid.');
            foreach ($accounts as $account) {
                $user = auth()->getProvider()->findById($account['id']);
                if (!$user || !$user->active || $user->getGroups() !== [$account['group']]) throw new \RuntimeException('Akun lokal berubah. Periksa file kredensial/akun sebelum penyiapan ulang.');
            }
        } else {
            if (!$db->transBegin()) throw new \RuntimeException('Transaksi akun gagal dimulai.');
            $committed = false;
            try {
                foreach (['cs', 'supervisor'] as $group) {
                    $username = 'uat9d_' . $group . '_' . bin2hex(random_bytes(3));
                    $password = bin2hex(random_bytes(16));
                    $email = $username . '@example.test';
                    $user = new User(['username' => $username, 'active' => 1, 'email' => $email, 'password' => $password]);
                    $users = auth()->getProvider();
                    if (!$users->save($user)) throw new \RuntimeException('Akun UAT gagal disimpan.');
                    $id = (int) $users->getInsertID();
                    $users->findById($id)->syncGroups($group);
                    if (!(new \Cirebonweb\Models\UserProfilModel())->insert(['user_id' => $id])) throw new \RuntimeException('Profil UAT gagal disimpan.');
                    $accounts[] = ['id' => $id, 'email' => $email, 'password' => $password, 'group' => $group];
                }
                if (!is_dir(dirname($credentialPath)) && !mkdir(dirname($credentialPath), 0700, true)) throw new \RuntimeException('Folder kredensial gagal dibuat.');
                $handle = fopen($credentialPath, 'x');
                if (!$handle) throw new \RuntimeException('File kredensial sudah ada atau tidak writable.');
                try { if (fwrite($handle, json_encode($accounts, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)) === false) throw new \RuntimeException('Kredensial gagal ditulis.'); }
                finally { fclose($handle); }
                if (!$db->transStatus() || !$db->transCommit()) throw new \RuntimeException('Commit akun UAT gagal.');
                $committed = true;
            } finally { if (!$committed) { $db->transRollback(); if (is_file($credentialPath)) unlink($credentialPath); } }
        }
        $env = file_get_contents($envPath);
        $allowlist = array_filter(array_map('trim', explode(',', config('PrintingDevelopment')->accountIds)));
        foreach ($accounts as $account) $allowlist[] = (string) $account['id'];
        $line = "printingdevelopment.accountIds = '" . implode(',', array_unique($allowlist)) . "'";
        $env = preg_replace('/^\s*printingdevelopment\.accountIds\s*=.*$/m', $line, $env, -1, $count);
        if (!$count) $env .= PHP_EOL . $line . PHP_EOL;
        if (file_put_contents($envPath, $env, LOCK_EX) === false) throw new \RuntimeException('Allowlist lokal gagal ditulis.');
        // Nilai eksperimen eksplisit; bukan batas diskon operasional yang disahkan.
        service('settings')->set('Printing.diskonMaksPersen', '10');
        CLI::write('Target terverifikasi: development / portal_ma. Master dummy dan akun UAT siap.');
        CLI::write('Kredensial lokal (jangan commit/bagikan): ' . $credentialPath);
        CLI::write('Allowlist .env lokal diperbarui; fixture batas diskon normal 10%. Restart server lokal bila diperlukan.');
    }
}