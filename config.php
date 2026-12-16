<?php
// ===== Einstellungen Seifenkistenrallye =====
// Wohin gehen die Anmeldungen? (mehrere Adressen mit Komma trennen)
// Zum Testen hier die eigene Adresse eintragen, später die des OK.
const MAIL_TO = 'test@example.com';
// Absender für alle Mails. Muss eine Adresse auf der eigenen Domain sein (Infomaniak).
const MAIL_FROM = 'anmeldung@seifenkistenrallye.ch';
const MAIL_FROM_NAME = 'Horwer Seifenkistenrallye';
// Antwortadresse für die Bestätigungsmail an die Teilnehmenden
const MAIL_REPLY_TO = 'info@seifenkistenrallye.ch';
// Passwort für die Anmeldeliste unter /admin/  -> UNBEDINGT ÄNDERN
const ADMIN_PASSWORD = 'bitte-aendern';
// Anmeldeschluss (danach ist das Formular gesperrt)
const DEADLINE = '2027-05-12 23:59:59';
// Datei mit allen Anmeldungen
const DATA_FILE = __DIR__ . '/data/anmeldungen.csv';
