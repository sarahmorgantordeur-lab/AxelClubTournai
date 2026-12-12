<?php
// $role vide = tous les membres ; sinon 'patineur', 'parent' ou 'admin'.
function member_rows(PDO $pdo, string $role = ''): Generator {
    yield ['Type', 'Groupe', 'Nom', 'Prénom', 'E-mail'];
    $sql = <<<'SQL'
        WITH types(role, label, priority) AS (
            VALUES ('patineur','Patineur',1), ('parent','Parent',2), ('admin','Admin',3)
        ), family AS (
            SELECT DISTINCT pc.parent_id, c.group_id
            FROM parent_child pc JOIN users c ON c.id = pc.child_id
            WHERE c.group_id IS NOT NULL
        )
        SELECT t.label, COALESCE(g.name, 'Sans groupe'), u.last_name, u.first_name, u.email
        FROM users u
        LEFT JOIN types t ON EXISTS (SELECT 1 FROM json_each(u.roles) WHERE value = t.role)
        LEFT JOIN family f ON t.role = 'parent' AND f.parent_id = u.id
        LEFT JOIN groups g ON g.id = COALESCE(f.group_id, u.group_id)
        WHERE :role = '' OR t.role = :role
        ORDER BY COALESCE(t.priority, 4), g.name IS NULL, name_key(COALESCE(g.name,'')),
                 name_key(u.last_name), name_key(u.first_name), u.id
        SQL;
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['role' => $role]);
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        $row[0] ??= 'Autre';
        yield $row;
    }
}

function license_rows(PDO $pdo, string $role = ''): Generator {
    yield ['Nom', 'Prénom', 'Numéro de licence'];
    $stmt = $pdo->prepare("SELECT last_name, first_name, COALESCE(license_number, '') FROM users
        WHERE :role = '' OR EXISTS (SELECT 1 FROM json_each(roles) WHERE value = :role)
        ORDER BY name_key(last_name), name_key(first_name), id");
    $stmt->execute(['role' => $role]);
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        yield $row;
    }
}

function export_members(PDO $pdo, string $role = ''): void {
    export_xlsx(member_rows($pdo, $role), [23, 23, 23, 23, 42], 'Membres', 'membres' . ($role ? "-{$role}s" : ''));
}

function export_licenses(PDO $pdo, string $role = ''): void {
    export_xlsx(license_rows($pdo, $role), [23, 23, 23], 'Licences', 'licences' . ($role ? "-{$role}s" : ''));
}

/** @param int[] $widths Largeur de chaque colonne (26 colonnes maximum). */
function export_xlsx(iterable $rows, array $widths, string $sheet_name, string $filename): void {
    if (!class_exists(ZipArchive::class)) {
        flash("L’extension PHP ZIP est nécessaire pour l’export Excel.", 'error');
        redirect('/admin/users');
    }
    $path = tempnam(sys_get_temp_dir(), 'axel-');
    try {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Création du classeur impossible.');
        }
        $package = 'http://schemas.openxmlformats.org/package/2006';
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $sheet = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $mime = 'application/vnd.openxmlformats-officedocument.spreadsheetml';
        $zip->addFromString('[Content_Types].xml', <<<XML
            <Types xmlns="$package/content-types">
              <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
              <Override PartName="/xl/workbook.xml" ContentType="$mime.sheet.main+xml"/>
              <Override PartName="/xl/worksheets/sheet1.xml" ContentType="$mime.worksheet+xml"/>
            </Types>
            XML);
        $zip->addFromString('_rels/.rels', <<<XML
            <Relationships xmlns="$package/relationships">
              <Relationship Id="rId1" Type="$rel/officeDocument" Target="xl/workbook.xml"/>
            </Relationships>
            XML);
        $zip->addFromString('xl/workbook.xml', <<<XML
            <workbook xmlns="$sheet" xmlns:r="$rel">
              <sheets><sheet name="$sheet_name" sheetId="1" r:id="rId1"/></sheets>
            </workbook>
            XML);
        $zip->addFromString('xl/_rels/workbook.xml.rels', <<<XML
            <Relationships xmlns="$package/relationships">
              <Relationship Id="rId1" Type="$rel/worksheet" Target="worksheets/sheet1.xml"/>
            </Relationships>
            XML);
        $cols = '';
        foreach ($widths as $i => $width) {
            $n = $i + 1;
            $cols .= "<col min=\"$n\" max=\"$n\" width=\"$width\" customWidth=\"1\"/>";
        }
        $last_col = chr(64 + count($widths));
        $xml = <<<XML
            <worksheet xmlns="$sheet">
              <sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>
              <cols>$cols</cols>
              <sheetData>
            XML;
        foreach ($rows as $index => $row) {
            $number = $index + 1;
            $xml .= '<row r="' . $number . '">';
            foreach ($row as $col => $value) {
                // Les valeurs saisies restent du texte, même si elles commencent par "=".
                $text = htmlspecialchars($value, ENT_XML1 | ENT_SUBSTITUTE | ENT_DISALLOWED, 'UTF-8');
                $cell = chr(65 + $col) . $number;
                $xml .= '<c r="' . $cell . '" t="inlineStr"><is><t>' . $text . '</t></is></c>';
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData><autoFilter ref="A1:' . $last_col . $number . '"/></worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml);
        if (!$zip->close()) {
            throw new RuntimeException('Écriture du classeur impossible.');
        }
        header("Content-Type: $mime.sheet");
        header('Content-Disposition: attachment; filename="' . $filename . '-' . date('Y-m-d') . '.xlsx"');
        header('Cache-Control: private, no-store');
        readfile($path);
    } finally {
        unlink($path);
    }
}
