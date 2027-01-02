UPDATE stylesheets
SET uri = 'night', name = 'Night'
WHERE uri = 'Experemental'
  AND NOT EXISTS (SELECT 1 FROM (SELECT DISTINCT uri FROM stylesheets) AS themes WHERE themes.uri = 'night');

INSERT INTO stylesheets (uri, name)
SELECT 'night', 'Night'
WHERE NOT EXISTS (SELECT 1 FROM stylesheets WHERE uri = 'night');
