DROP TRIGGER IF EXISTS trg_dp_nota_bayar_after_insert$$
CREATE TRIGGER trg_dp_nota_bayar_after_insert
AFTER INSERT ON dp_nota_bayar
FOR EACH ROW
BEGIN
    UPDATE dp_nota n
    SET bayar = COALESCE((SELECT SUM(b.uang_bayar) FROM dp_nota_bayar b WHERE b.nota_id = NEW.nota_id), 0)
              - COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id = NEW.nota_id), 0),
        sisa = GREATEST(0, n.total - (COALESCE((SELECT SUM(b.uang_bayar) FROM dp_nota_bayar b WHERE b.nota_id = NEW.nota_id), 0) - COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id = NEW.nota_id), 0))),
        kelebihan_bayar = GREATEST(0, (COALESCE((SELECT SUM(b.uang_bayar) FROM dp_nota_bayar b WHERE b.nota_id = NEW.nota_id), 0) - COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id = NEW.nota_id), 0)) - n.total)
    WHERE n.id = NEW.nota_id;
END$$

DROP TRIGGER IF EXISTS trg_dp_nota_bayar_after_update$$
CREATE TRIGGER trg_dp_nota_bayar_after_update
AFTER UPDATE ON dp_nota_bayar
FOR EACH ROW
BEGIN
    UPDATE dp_nota n
    SET bayar = COALESCE((SELECT SUM(b.uang_bayar) FROM dp_nota_bayar b WHERE b.nota_id = OLD.nota_id), 0) - COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id = OLD.nota_id), 0),
        sisa = GREATEST(0, n.total - (COALESCE((SELECT SUM(b.uang_bayar) FROM dp_nota_bayar b WHERE b.nota_id = OLD.nota_id), 0) - COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id = OLD.nota_id), 0))),
        kelebihan_bayar = GREATEST(0, (COALESCE((SELECT SUM(b.uang_bayar) FROM dp_nota_bayar b WHERE b.nota_id = OLD.nota_id), 0) - COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id = OLD.nota_id), 0)) - n.total)
    WHERE n.id = OLD.nota_id;
    UPDATE dp_nota n
    SET bayar = COALESCE((SELECT SUM(b.uang_bayar) FROM dp_nota_bayar b WHERE b.nota_id = NEW.nota_id), 0) - COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id = NEW.nota_id), 0),
        sisa = GREATEST(0, n.total - (COALESCE((SELECT SUM(b.uang_bayar) FROM dp_nota_bayar b WHERE b.nota_id = NEW.nota_id), 0) - COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id = NEW.nota_id), 0))),
        kelebihan_bayar = GREATEST(0, (COALESCE((SELECT SUM(b.uang_bayar) FROM dp_nota_bayar b WHERE b.nota_id = NEW.nota_id), 0) - COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id = NEW.nota_id), 0)) - n.total)
    WHERE n.id = NEW.nota_id;
END$$

DROP TRIGGER IF EXISTS trg_dp_nota_bayar_after_delete$$
CREATE TRIGGER trg_dp_nota_bayar_after_delete
AFTER DELETE ON dp_nota_bayar
FOR EACH ROW
BEGIN
    UPDATE dp_nota n
    SET bayar = COALESCE((SELECT SUM(b.uang_bayar) FROM dp_nota_bayar b WHERE b.nota_id = OLD.nota_id), 0) - COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id = OLD.nota_id), 0),
        sisa = GREATEST(0, n.total - (COALESCE((SELECT SUM(b.uang_bayar) FROM dp_nota_bayar b WHERE b.nota_id = OLD.nota_id), 0) - COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id = OLD.nota_id), 0))),
        kelebihan_bayar = GREATEST(0, (COALESCE((SELECT SUM(b.uang_bayar) FROM dp_nota_bayar b WHERE b.nota_id = OLD.nota_id), 0) - COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id = OLD.nota_id), 0)) - n.total)
    WHERE n.id = OLD.nota_id;
END$$

DROP TRIGGER IF EXISTS trg_dp_nota_refund_after_insert$$
CREATE TRIGGER trg_dp_nota_refund_after_insert
AFTER INSERT ON dp_nota_refund
FOR EACH ROW
BEGIN
    UPDATE dp_nota n
    SET bayar = COALESCE((SELECT SUM(b.uang_bayar) FROM dp_nota_bayar b WHERE b.nota_id = NEW.nota_id), 0) - COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id = NEW.nota_id), 0),
        sisa = GREATEST(0, n.total - (COALESCE((SELECT SUM(b.uang_bayar) FROM dp_nota_bayar b WHERE b.nota_id = NEW.nota_id), 0) - COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id = NEW.nota_id), 0))),
        kelebihan_bayar = GREATEST(0, (COALESCE((SELECT SUM(b.uang_bayar) FROM dp_nota_bayar b WHERE b.nota_id = NEW.nota_id), 0) - COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id = NEW.nota_id), 0)) - n.total)
    WHERE n.id = NEW.nota_id;
END$$

DROP TRIGGER IF EXISTS trg_dp_nota_refund_after_update$$
CREATE TRIGGER trg_dp_nota_refund_after_update
AFTER UPDATE ON dp_nota_refund
FOR EACH ROW
BEGIN
    UPDATE dp_nota n
    SET bayar = COALESCE((SELECT SUM(b.uang_bayar) FROM dp_nota_bayar b WHERE b.nota_id = OLD.nota_id), 0) - COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id = OLD.nota_id), 0),
        sisa = GREATEST(0, n.total - (COALESCE((SELECT SUM(b.uang_bayar) FROM dp_nota_bayar b WHERE b.nota_id = OLD.nota_id), 0) - COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id = OLD.nota_id), 0))),
        kelebihan_bayar = GREATEST(0, (COALESCE((SELECT SUM(b.uang_bayar) FROM dp_nota_bayar b WHERE b.nota_id = OLD.nota_id), 0) - COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id = OLD.nota_id), 0)) - n.total)
    WHERE n.id = OLD.nota_id;
    UPDATE dp_nota n
    SET bayar = COALESCE((SELECT SUM(b.uang_bayar) FROM dp_nota_bayar b WHERE b.nota_id = NEW.nota_id), 0) - COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id = NEW.nota_id), 0),
        sisa = GREATEST(0, n.total - (COALESCE((SELECT SUM(b.uang_bayar) FROM dp_nota_bayar b WHERE b.nota_id = NEW.nota_id), 0) - COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id = NEW.nota_id), 0))),
        kelebihan_bayar = GREATEST(0, (COALESCE((SELECT SUM(b.uang_bayar) FROM dp_nota_bayar b WHERE b.nota_id = NEW.nota_id), 0) - COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id = NEW.nota_id), 0)) - n.total)
    WHERE n.id = NEW.nota_id;
END$$

DROP TRIGGER IF EXISTS trg_dp_nota_refund_after_delete$$
CREATE TRIGGER trg_dp_nota_refund_after_delete
AFTER DELETE ON dp_nota_refund
FOR EACH ROW
BEGIN
    UPDATE dp_nota n
    SET bayar = COALESCE((SELECT SUM(b.uang_bayar) FROM dp_nota_bayar b WHERE b.nota_id = OLD.nota_id), 0) - COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id = OLD.nota_id), 0),
        sisa = GREATEST(0, n.total - (COALESCE((SELECT SUM(b.uang_bayar) FROM dp_nota_bayar b WHERE b.nota_id = OLD.nota_id), 0) - COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id = OLD.nota_id), 0))),
        kelebihan_bayar = GREATEST(0, (COALESCE((SELECT SUM(b.uang_bayar) FROM dp_nota_bayar b WHERE b.nota_id = OLD.nota_id), 0) - COALESCE((SELECT SUM(r.nominal) FROM dp_nota_refund r WHERE r.nota_id = OLD.nota_id), 0)) - n.total)
    WHERE n.id = OLD.nota_id;
END$$