-- SP para sumar puntos
CREATE OR REPLACE FUNCTION sumar_puntos()
RETURNS TRIGGER AS $$
DECLARE
    puntos_sumados integer := 0;
BEGIN
    -- Calcular suma de montos de las reservas
    SELECT COALESCE(SUM(monto), 0) -- por si la agenda no tiene reservas
    INTO puntos_sumados
    FROM reserva
    WHERE agenda_id = NEW.id;

    puntos_sumados := ROUND(puntos_sumados / 1000);

    -- Sumar puntos al usuario
    UPDATE usuario
    SET puntos = puntos + puntos_sumados
    WHERE correo = NEW.correo_usuario;

    RETURN NEW;

END; $$ language plpgsql;

-- Trigger para el SP
CREATE TRIGGER trigger_sumar_puntos
AFTER INSERT ON agenda
FOR EACH ROW
EXECUTE FUNCTION sumar_puntos();
