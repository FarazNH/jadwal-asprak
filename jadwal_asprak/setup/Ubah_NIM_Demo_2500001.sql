USE jadwal_asprak;

UPDATE asisten_praktikum
SET nim = CASE email
    WHEN 'rani@example.test' THEN '2500001'
    WHEN 'dimas@example.test' THEN '2500002'
    WHEN 'sinta@example.test' THEN '2500003'
    WHEN 'bagas@example.test' THEN '2500004'
END
WHERE (email = 'rani@example.test' AND nim IN ('DEMO001', '2512345'))
   OR (email = 'dimas@example.test' AND nim IN ('DEMO002', '2512346'))
   OR (email = 'sinta@example.test' AND nim = 'DEMO003')
   OR (email = 'bagas@example.test' AND nim = 'DEMO004');

SELECT asisten, nim
FROM asisten_praktikum
WHERE email IN ('rani@example.test', 'dimas@example.test', 'sinta@example.test', 'bagas@example.test')
ORDER BY nim;
