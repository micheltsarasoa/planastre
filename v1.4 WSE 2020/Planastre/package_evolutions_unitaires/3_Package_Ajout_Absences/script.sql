ALTER TABLE absences ADD MATIN boolean not null, ADD APRES_MIDI boolean not null;

UPDATE absences SET MATIN = 1, APRES_MIDI = 1;
