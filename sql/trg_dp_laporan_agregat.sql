DROP TRIGGER IF EXISTS trg_dp_laporan_before_insert$$
CREATE TRIGGER trg_dp_laporan_before_insert
BEFORE INSERT ON dp_laporan
FOR EACH ROW
BEGIN
    IF NEW.shift = 0 AND (NEW.is_legacy <> 1 OR COALESCE(@portal_ma_import_legacy, 0) <> 1) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Laporan shift 0 hanya untuk import legacy';
    END IF;
    IF COALESCE(@portal_ma_import_legacy, 0) = 0 THEN
        SET NEW.pemasukan = 0;
        SET NEW.pengeluaran = 0;
        SET NEW.pendapatan = 0;
        SET NEW.tunai = 0;
        SET NEW.transfer = 0;
        SET NEW.qris = 0;
        SET NEW.nominal_setor_otomatis = 0;
        SET NEW.selisih_setor = CASE WHEN NEW.nominal_setor_aktual IS NULL THEN 0 ELSE CAST(NEW.nominal_setor_aktual AS SIGNED) END;
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_dp_laporan_before_update$$
CREATE TRIGGER trg_dp_laporan_before_update
BEFORE UPDATE ON dp_laporan
FOR EACH ROW
BEGIN
    DECLARE pemasukan_bruto BIGINT DEFAULT 0;
    DECLARE pengeluaran_legacy BIGINT DEFAULT 0;
    DECLARE tunai_bruto BIGINT DEFAULT 0;
    DECLARE transfer_bruto BIGINT DEFAULT 0;
    DECLARE qris_bruto BIGINT DEFAULT 0;
    DECLARE refund_total BIGINT DEFAULT 0;
    DECLARE refund_tunai BIGINT DEFAULT 0;
    DECLARE refund_transfer BIGINT DEFAULT 0;
    DECLARE refund_qris BIGINT DEFAULT 0;

    IF COALESCE(@portal_ma_import_legacy, 0) = 0
        AND (NEW.shift <> OLD.shift OR NEW.is_legacy <> OLD.is_legacy)
        AND (OLD.shift = 0 OR NEW.shift = 0 OR OLD.is_legacy = 1 OR NEW.is_legacy = 1) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Identitas laporan legacy tidak boleh diubah';
    END IF;

    IF COALESCE(@portal_ma_import_legacy, 0) = 0
        AND (OLD.is_legacy = 1 OR OLD.shift = 0)
        AND COALESCE(@portal_ma_reconcile_legacy, 0) <> 1 THEN
        SET NEW.pemasukan = OLD.pemasukan;
        SET NEW.pengeluaran = OLD.pengeluaran;
        SET NEW.pendapatan = OLD.pendapatan;
        SET NEW.tunai = OLD.tunai;
        SET NEW.transfer = OLD.transfer;
        SET NEW.qris = OLD.qris;
        SET NEW.nominal_setor_otomatis = OLD.nominal_setor_otomatis;
        SET NEW.nominal_setor_aktual = OLD.nominal_setor_aktual;
        SET NEW.selisih_setor = OLD.selisih_setor;
    ELSEIF COALESCE(@portal_ma_import_legacy, 0) = 0 THEN
        SELECT
            COALESCE(SUM(CAST(i.pemasukan AS SIGNED)), 0),
            COALESCE(SUM(CAST(i.pengeluaran AS SIGNED)), 0),
            COALESCE(SUM(CASE WHEN i.metode_bayar = 0 THEN CAST(i.pemasukan AS SIGNED) ELSE 0 END), 0),
            COALESCE(SUM(CASE WHEN i.metode_bayar = 1 THEN CAST(i.pemasukan AS SIGNED) ELSE 0 END), 0),
            COALESCE(SUM(CASE WHEN i.metode_bayar = 2 THEN CAST(i.pemasukan AS SIGNED) ELSE 0 END), 0)
        INTO pemasukan_bruto, pengeluaran_legacy, tunai_bruto, transfer_bruto, qris_bruto
        FROM dp_laporan_isi i
        WHERE i.laporan_id = NEW.id;

        SELECT
            COALESCE(SUM(CAST(r.nominal AS SIGNED)), 0),
            COALESCE(SUM(CASE WHEN r.metode_refund = 0 THEN CAST(r.nominal AS SIGNED) ELSE 0 END), 0),
            COALESCE(SUM(CASE WHEN r.metode_refund = 1 THEN CAST(r.nominal AS SIGNED) ELSE 0 END), 0),
            COALESCE(SUM(CASE WHEN r.metode_refund = 2 THEN CAST(r.nominal AS SIGNED) ELSE 0 END), 0)
        INTO refund_total, refund_tunai, refund_transfer, refund_qris
        FROM dp_nota_refund r
        WHERE r.laporan_id = NEW.id;

        SET NEW.pemasukan = pemasukan_bruto;
        SET NEW.pengeluaran = pengeluaran_legacy;
        SET NEW.pendapatan = pemasukan_bruto - pengeluaran_legacy - refund_total;
        SET NEW.tunai = tunai_bruto - refund_tunai;
        SET NEW.transfer = transfer_bruto - refund_transfer;
        SET NEW.qris = qris_bruto - refund_qris;
        SET NEW.nominal_setor_otomatis = NEW.tunai;
        SET NEW.selisih_setor = CASE
            WHEN NEW.nominal_setor_aktual IS NULL THEN 0
            ELSE CAST(NEW.nominal_setor_aktual AS SIGNED) - CAST(NEW.nominal_setor_otomatis AS SIGNED)
        END;
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_dp_laporan_isi_after_insert$$
CREATE TRIGGER trg_dp_laporan_isi_after_insert
AFTER INSERT ON dp_laporan_isi
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM dp_laporan WHERE id = NEW.laporan_id AND (shift = 0 OR is_legacy = 1))
        AND (NEW.is_legacy <> 1 OR (COALESCE(@portal_ma_import_legacy, 0) <> 1 AND COALESCE(@portal_ma_reconcile_legacy, 0) <> 1)) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Laporan legacy tidak menerima transaksi operasional';
    END IF;
    IF COALESCE(@portal_ma_import_legacy, 0) = 0 THEN
        UPDATE dp_laporan SET updated_at = updated_at WHERE id = NEW.laporan_id;
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_dp_laporan_isi_after_update$$
CREATE TRIGGER trg_dp_laporan_isi_after_update
AFTER UPDATE ON dp_laporan_isi
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM dp_laporan WHERE id IN (OLD.laporan_id, NEW.laporan_id) AND (shift = 0 OR is_legacy = 1))
        AND (NEW.is_legacy <> 1 OR (COALESCE(@portal_ma_import_legacy, 0) <> 1 AND COALESCE(@portal_ma_reconcile_legacy, 0) <> 1)) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Koreksi detail legacy memerlukan rekonsiliasi';
    END IF;
    IF COALESCE(@portal_ma_import_legacy, 0) = 0 THEN
        UPDATE dp_laporan SET updated_at = updated_at WHERE id = OLD.laporan_id;
        IF NEW.laporan_id <> OLD.laporan_id THEN
            UPDATE dp_laporan SET updated_at = updated_at WHERE id = NEW.laporan_id;
        END IF;
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_dp_laporan_isi_after_delete$$
CREATE TRIGGER trg_dp_laporan_isi_after_delete
AFTER DELETE ON dp_laporan_isi
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM dp_laporan WHERE id = OLD.laporan_id AND (shift = 0 OR is_legacy = 1))
        AND COALESCE(@portal_ma_import_legacy, 0) <> 1 AND COALESCE(@portal_ma_reconcile_legacy, 0) <> 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Koreksi detail legacy memerlukan rekonsiliasi';
    END IF;
    IF COALESCE(@portal_ma_import_legacy, 0) = 0 THEN
        UPDATE dp_laporan SET updated_at = updated_at WHERE id = OLD.laporan_id;
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_dp_nota_refund_laporan_after_insert$$
CREATE TRIGGER trg_dp_nota_refund_laporan_after_insert
AFTER INSERT ON dp_nota_refund
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM dp_laporan WHERE id = NEW.laporan_id AND (shift = 0 OR is_legacy = 1)) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Refund operasional tidak boleh menuju laporan legacy';
    END IF;
    IF COALESCE(@portal_ma_import_legacy, 0) = 0 AND NEW.laporan_id IS NOT NULL THEN
        UPDATE dp_laporan SET updated_at = updated_at WHERE id = NEW.laporan_id;
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_dp_nota_refund_laporan_after_update$$
CREATE TRIGGER trg_dp_nota_refund_laporan_after_update
AFTER UPDATE ON dp_nota_refund
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM dp_laporan WHERE id IN (OLD.laporan_id, NEW.laporan_id) AND (shift = 0 OR is_legacy = 1)) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Refund operasional tidak boleh menuju laporan legacy';
    END IF;
    IF COALESCE(@portal_ma_import_legacy, 0) = 0 THEN
        IF OLD.laporan_id IS NOT NULL THEN
            UPDATE dp_laporan SET updated_at = updated_at WHERE id = OLD.laporan_id;
        END IF;
        IF NEW.laporan_id IS NOT NULL AND (OLD.laporan_id IS NULL OR NEW.laporan_id <> OLD.laporan_id) THEN
            UPDATE dp_laporan SET updated_at = updated_at WHERE id = NEW.laporan_id;
        END IF;
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_dp_nota_refund_laporan_after_delete$$
CREATE TRIGGER trg_dp_nota_refund_laporan_after_delete
AFTER DELETE ON dp_nota_refund
FOR EACH ROW
BEGIN
    IF COALESCE(@portal_ma_import_legacy, 0) = 0 AND OLD.laporan_id IS NOT NULL THEN
        UPDATE dp_laporan SET updated_at = updated_at WHERE id = OLD.laporan_id;
    END IF;
END$$