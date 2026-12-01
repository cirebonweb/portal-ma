DROP TRIGGER IF EXISTS trg_dp_nota_before_insert$$
CREATE TRIGGER trg_dp_nota_before_insert
BEFORE INSERT ON dp_nota
FOR EACH ROW
BEGIN
    DECLARE saldo DECIMAL(38,0) DEFAULT 0;
    IF COALESCE(@portal_ma_import_legacy, 0) = 0 THEN
        SET saldo = CASE WHEN NEW.is_legacy = 1 THEN CAST(NEW.legacy_bayar AS DECIMAL(38,0)) ELSE 0 END;
        IF saldo < 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Saldo pembayaran bersih tidak boleh negatif';
        END IF;
        IF ABS(CAST(NEW.total AS DECIMAL(38,0)) - saldo) > 4294967295 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Selisih nota melampaui kapasitas';
        END IF;
        SET NEW.bayar = saldo;
        SET NEW.sisa = GREATEST(0, CAST(NEW.total AS DECIMAL(38,0)) - CAST(NEW.bayar AS DECIMAL(38,0)));
        SET NEW.kelebihan_bayar = GREATEST(0, CAST(NEW.bayar AS DECIMAL(38,0)) - CAST(NEW.total AS DECIMAL(38,0)));
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_dp_nota_before_update$$
CREATE TRIGGER trg_dp_nota_before_update
BEFORE UPDATE ON dp_nota
FOR EACH ROW
BEGIN
    DECLARE pembayaran_delta DECIMAL(38,0) DEFAULT 0;
    DECLARE refund_delta DECIMAL(38,0) DEFAULT 0;
    DECLARE bayar_bersih DECIMAL(38,0) DEFAULT 0;

    IF COALESCE(@portal_ma_import_legacy, 0) = 0 THEN
        SELECT COALESCE(SUM(CAST(b.uang_bayar AS DECIMAL(38,0))), 0)
        INTO pembayaran_delta
        FROM dp_nota_bayar b
        WHERE b.nota_id = NEW.id AND b.is_legacy = 0;

        SELECT COALESCE(SUM(CAST(r.nominal AS DECIMAL(38,0))), 0)
        INTO refund_delta
        FROM dp_nota_refund r
        WHERE r.nota_id = NEW.id;

        SET bayar_bersih = CASE WHEN NEW.is_legacy = 1 THEN CAST(NEW.legacy_bayar AS DECIMAL(38,0)) ELSE 0 END
            + pembayaran_delta - refund_delta;

        IF bayar_bersih < 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Saldo pembayaran bersih tidak boleh negatif';
        END IF;

        IF bayar_bersih > 9223372036854775807 OR ABS(CAST(NEW.total AS DECIMAL(38,0)) - bayar_bersih) > 4294967295 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Saldo atau selisih nota melampaui kapasitas';
        END IF;
        SET NEW.bayar = bayar_bersih;
        SET NEW.sisa = GREATEST(0, CAST(NEW.total AS DECIMAL(38,0)) - bayar_bersih);
        SET NEW.kelebihan_bayar = GREATEST(0, bayar_bersih - CAST(NEW.total AS DECIMAL(38,0)));
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_dp_nota_bayar_after_insert$$
CREATE TRIGGER trg_dp_nota_bayar_after_insert
AFTER INSERT ON dp_nota_bayar
FOR EACH ROW
BEGIN
    IF COALESCE(@portal_ma_import_legacy, 0) = 0 AND NEW.is_legacy = 0 THEN
        UPDATE dp_nota SET updated_at = updated_at WHERE id = NEW.nota_id;
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_dp_nota_bayar_after_update$$
CREATE TRIGGER trg_dp_nota_bayar_after_update
AFTER UPDATE ON dp_nota_bayar
FOR EACH ROW
BEGIN
    IF COALESCE(@portal_ma_import_legacy, 0) = 0 THEN
        IF OLD.is_legacy = 0 OR NEW.is_legacy = 0 THEN
            UPDATE dp_nota SET updated_at = updated_at WHERE id = OLD.nota_id;
        END IF;
        IF NEW.is_legacy = 0 AND NEW.nota_id <> OLD.nota_id THEN
            UPDATE dp_nota SET updated_at = updated_at WHERE id = NEW.nota_id;
        END IF;
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_dp_nota_bayar_after_delete$$
CREATE TRIGGER trg_dp_nota_bayar_after_delete
AFTER DELETE ON dp_nota_bayar
FOR EACH ROW
BEGIN
    IF COALESCE(@portal_ma_import_legacy, 0) = 0 AND OLD.is_legacy = 0 THEN
        UPDATE dp_nota SET updated_at = updated_at WHERE id = OLD.nota_id;
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_dp_nota_refund_after_insert$$
CREATE TRIGGER trg_dp_nota_refund_after_insert
AFTER INSERT ON dp_nota_refund
FOR EACH ROW
BEGIN
    IF COALESCE(@portal_ma_import_legacy, 0) = 0 THEN
        UPDATE dp_nota SET updated_at = updated_at WHERE id = NEW.nota_id;
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_dp_nota_refund_after_update$$
CREATE TRIGGER trg_dp_nota_refund_after_update
AFTER UPDATE ON dp_nota_refund
FOR EACH ROW
BEGIN
    IF COALESCE(@portal_ma_import_legacy, 0) = 0 THEN
        UPDATE dp_nota SET updated_at = updated_at WHERE id = OLD.nota_id;
        IF NEW.nota_id <> OLD.nota_id THEN
            UPDATE dp_nota SET updated_at = updated_at WHERE id = NEW.nota_id;
        END IF;
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_dp_nota_refund_after_delete$$
CREATE TRIGGER trg_dp_nota_refund_after_delete
AFTER DELETE ON dp_nota_refund
FOR EACH ROW
BEGIN
    IF COALESCE(@portal_ma_import_legacy, 0) = 0 THEN
        UPDATE dp_nota SET updated_at = updated_at WHERE id = OLD.nota_id;
    END IF;
END$$