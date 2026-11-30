DROP TRIGGER IF EXISTS trg_dp_laporan_isi_after_insert$$
CREATE TRIGGER trg_dp_laporan_isi_after_insert
AFTER INSERT ON dp_laporan_isi
FOR EACH ROW
BEGIN
    UPDATE dp_laporan l
    SET pemasukan = COALESCE((SELECT SUM(i.pemasukan) FROM dp_laporan_isi i WHERE i.laporan_id = NEW.laporan_id), 0),
        pengeluaran = COALESCE((SELECT SUM(i.pengeluaran) FROM dp_laporan_isi i WHERE i.laporan_id = NEW.laporan_id), 0),
        tunai = COALESCE((SELECT SUM(i.pemasukan) FROM dp_laporan_isi i WHERE i.laporan_id = NEW.laporan_id AND i.metode_bayar = 0), 0),
        transfer = COALESCE((SELECT SUM(i.pemasukan) FROM dp_laporan_isi i WHERE i.laporan_id = NEW.laporan_id AND i.metode_bayar = 1), 0),
        qris = COALESCE((SELECT SUM(i.pemasukan) FROM dp_laporan_isi i WHERE i.laporan_id = NEW.laporan_id AND i.metode_bayar = 2), 0)
    WHERE l.id = NEW.laporan_id;
END$$

DROP TRIGGER IF EXISTS trg_dp_laporan_isi_after_update$$
CREATE TRIGGER trg_dp_laporan_isi_after_update
AFTER UPDATE ON dp_laporan_isi
FOR EACH ROW
BEGIN
    UPDATE dp_laporan l SET pemasukan = COALESCE((SELECT SUM(i.pemasukan) FROM dp_laporan_isi i WHERE i.laporan_id = OLD.laporan_id), 0), pengeluaran = COALESCE((SELECT SUM(i.pengeluaran) FROM dp_laporan_isi i WHERE i.laporan_id = OLD.laporan_id), 0), tunai = COALESCE((SELECT SUM(i.pemasukan) FROM dp_laporan_isi i WHERE i.laporan_id = OLD.laporan_id AND i.metode_bayar = 0), 0), transfer = COALESCE((SELECT SUM(i.pemasukan) FROM dp_laporan_isi i WHERE i.laporan_id = OLD.laporan_id AND i.metode_bayar = 1), 0), qris = COALESCE((SELECT SUM(i.pemasukan) FROM dp_laporan_isi i WHERE i.laporan_id = OLD.laporan_id AND i.metode_bayar = 2), 0) WHERE l.id = OLD.laporan_id;
    UPDATE dp_laporan l SET pemasukan = COALESCE((SELECT SUM(i.pemasukan) FROM dp_laporan_isi i WHERE i.laporan_id = NEW.laporan_id), 0), pengeluaran = COALESCE((SELECT SUM(i.pengeluaran) FROM dp_laporan_isi i WHERE i.laporan_id = NEW.laporan_id), 0), tunai = COALESCE((SELECT SUM(i.pemasukan) FROM dp_laporan_isi i WHERE i.laporan_id = NEW.laporan_id AND i.metode_bayar = 0), 0), transfer = COALESCE((SELECT SUM(i.pemasukan) FROM dp_laporan_isi i WHERE i.laporan_id = NEW.laporan_id AND i.metode_bayar = 1), 0), qris = COALESCE((SELECT SUM(i.pemasukan) FROM dp_laporan_isi i WHERE i.laporan_id = NEW.laporan_id AND i.metode_bayar = 2), 0) WHERE l.id = NEW.laporan_id;
END$$

DROP TRIGGER IF EXISTS trg_dp_laporan_isi_after_delete$$
CREATE TRIGGER trg_dp_laporan_isi_after_delete
AFTER DELETE ON dp_laporan_isi
FOR EACH ROW
BEGIN
    UPDATE dp_laporan l SET pemasukan = COALESCE((SELECT SUM(i.pemasukan) FROM dp_laporan_isi i WHERE i.laporan_id = OLD.laporan_id), 0), pengeluaran = COALESCE((SELECT SUM(i.pengeluaran) FROM dp_laporan_isi i WHERE i.laporan_id = OLD.laporan_id), 0), tunai = COALESCE((SELECT SUM(i.pemasukan) FROM dp_laporan_isi i WHERE i.laporan_id = OLD.laporan_id AND i.metode_bayar = 0), 0), transfer = COALESCE((SELECT SUM(i.pemasukan) FROM dp_laporan_isi i WHERE i.laporan_id = OLD.laporan_id AND i.metode_bayar = 1), 0), qris = COALESCE((SELECT SUM(i.pemasukan) FROM dp_laporan_isi i WHERE i.laporan_id = OLD.laporan_id AND i.metode_bayar = 2), 0) WHERE l.id = OLD.laporan_id;
END$$

DROP TRIGGER IF EXISTS trg_dp_laporan_before_insert$$
CREATE TRIGGER trg_dp_laporan_before_insert
BEFORE INSERT ON dp_laporan
FOR EACH ROW
BEGIN
    SET NEW.pendapatan = CAST(NEW.pemasukan AS SIGNED) - CAST(NEW.pengeluaran AS SIGNED) - CAST(COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.laporan_id = NEW.id), 0) AS SIGNED);
    SET NEW.nominal_setor_otomatis = NEW.tunai;
    SET NEW.selisih_setor = CASE WHEN NEW.nominal_setor_aktual IS NULL THEN 0 ELSE CAST(NEW.nominal_setor_aktual AS SIGNED) - CAST(NEW.nominal_setor_otomatis AS SIGNED) END;
END$$

DROP TRIGGER IF EXISTS trg_dp_laporan_before_update$$
CREATE TRIGGER trg_dp_laporan_before_update
BEFORE UPDATE ON dp_laporan
FOR EACH ROW
BEGIN
    SET NEW.pendapatan = CAST(NEW.pemasukan AS SIGNED) - CAST(NEW.pengeluaran AS SIGNED) - CAST(COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.laporan_id = NEW.id), 0) AS SIGNED);
    SET NEW.nominal_setor_otomatis = NEW.tunai;
    SET NEW.selisih_setor = CASE WHEN NEW.nominal_setor_aktual IS NULL THEN 0 ELSE CAST(NEW.nominal_setor_aktual AS SIGNED) - CAST(NEW.nominal_setor_otomatis AS SIGNED) END;
END$$

DROP TRIGGER IF EXISTS trg_dp_nota_refund_laporan_after_insert$$
CREATE TRIGGER trg_dp_nota_refund_laporan_after_insert
AFTER INSERT ON dp_nota_refund
FOR EACH ROW
BEGIN
    IF NEW.laporan_id IS NOT NULL THEN
        UPDATE dp_laporan l
        SET pendapatan = CAST(l.pemasukan AS SIGNED) - CAST(l.pengeluaran AS SIGNED) - CAST(COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.laporan_id = NEW.laporan_id), 0) AS SIGNED)
        WHERE l.id = NEW.laporan_id;
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_dp_nota_refund_laporan_after_update$$
CREATE TRIGGER trg_dp_nota_refund_laporan_after_update
AFTER UPDATE ON dp_nota_refund
FOR EACH ROW
BEGIN
    IF OLD.laporan_id IS NOT NULL THEN
        UPDATE dp_laporan l
        SET pendapatan = CAST(l.pemasukan AS SIGNED) - CAST(l.pengeluaran AS SIGNED) - CAST(COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.laporan_id = OLD.laporan_id), 0) AS SIGNED)
        WHERE l.id = OLD.laporan_id;
    END IF;
    IF NEW.laporan_id IS NOT NULL THEN
        UPDATE dp_laporan l
        SET pendapatan = CAST(l.pemasukan AS SIGNED) - CAST(l.pengeluaran AS SIGNED) - CAST(COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.laporan_id = NEW.laporan_id), 0) AS SIGNED)
        WHERE l.id = NEW.laporan_id;
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_dp_nota_refund_laporan_after_delete$$
CREATE TRIGGER trg_dp_nota_refund_laporan_after_delete
AFTER DELETE ON dp_nota_refund
FOR EACH ROW
BEGIN
    IF OLD.laporan_id IS NOT NULL THEN
        UPDATE dp_laporan l
        SET pendapatan = CAST(l.pemasukan AS SIGNED) - CAST(l.pengeluaran AS SIGNED) - CAST(COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.laporan_id = OLD.laporan_id), 0) AS SIGNED)
        WHERE l.id = OLD.laporan_id;
    END IF;
END$$