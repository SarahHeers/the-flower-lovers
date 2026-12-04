<?php

// Pfad zur XML-Datei
$xmlDatei = __DIR__ . '/../xml/muttertagsbrunch_2027.xml';

// Meldungen
$meldung = "";
$fehler = "";

// Formular wurde abgeschickt
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Eingaben auslesen
    $vorname = trim($_POST["vorname"] ?? "");
    $nachname = trim($_POST["nachname"] ?? "");
    $mailadresse = trim($_POST["mailadresse"] ?? "");
    $mobile = trim($_POST["mobile"] ?? "");
    $anzahl = $_POST["anzahl_personen"] ?? "";
    $bemerkungen = trim($_POST["bemerkungen"] ?? "");

    // Eingaben überprüfen
    if (
        $vorname === "" ||
        $nachname === "" ||
        !filter_var($mailadresse, FILTER_VALIDATE_EMAIL) ||
        $mobile === "" ||
        !ctype_digit((string)$anzahl) ||
        (int)$anzahl < 1 ||
        (int)$anzahl > 10
    ) {

        $fehler = "Bitte überprüfe deine Eingaben.";

    } else {

        // XML-Datei öffnen und gegen gleichzeitige Schreibzugriffe sperren
        $datei = fopen($xmlDatei, "c+");

        if ($datei === false) {

            $fehler = "Die XML-Datei konnte nicht geöffnet werden.";

        } elseif (!flock($datei, LOCK_EX)) {

            fclose($datei);
            $fehler = "Die XML-Datei ist momentan nicht verfügbar.";

        } else {

            $inhalt = stream_get_contents($datei);

            $xml = new DOMDocument("1.0", "UTF-8");
            $xml->formatOutput = true;
            $xml->resolveExternals = false;
            $xml->substituteEntities = false;

            if (
                trim($inhalt) === "" ||
                !$xml->loadXML($inhalt, LIBXML_NONET)
            ) {

                $fehler = "Die XML-Datei ist fehlerhaft.";

            } else {

                $wurzel = $xml->documentElement;

                // Neue Anmeldung erstellen
                $anmeldung = $xml->createElement("anmeldung");

                $daten = [
                    "vorname" => $vorname,
                    "nachname" => $nachname,
                    "mailadresse" => $mailadresse,
                    "mobile" => $mobile,
                    "anzahl_personen" => (string)(int)$anzahl,
                    "bemerkungen" => $bemerkungen
                ];

                // Alle Felder in XML schreiben
                foreach ($daten as $name => $wert) {

                    $element = $xml->createElement($name);
                    $element->appendChild(
                        $xml->createTextNode($wert)
                    );

                    $anmeldung->appendChild($element);
                }

                // Anmeldung hinzufügen
                $wurzel->appendChild($anmeldung);

                // XML-Datei speichern
                $neuerInhalt = $xml->saveXML();

                rewind($datei);
                ftruncate($datei, 0);

                $geschrieben = fwrite($datei, $neuerInhalt);

                if (
                    $geschrieben === false ||
                    $geschrieben !== strlen($neuerInhalt)
                ) {

                    $fehler = "Die Anmeldung konnte nicht gespeichert werden.";

                } else {

                    fflush($datei);
                    $meldung = "Vielen Dank! Deine Anmeldung wurde gespeichert.";

                }
            }

            flock($datei, LOCK_UN);
            fclose($datei);
        }
    }
}


// XML-Daten für die Anzeige auslesen
$anmeldungen = [];

if (file_exists($xmlDatei)) {

    $xmlAnzeige = new DOMDocument("1.0", "UTF-8");
    $xmlAnzeige->resolveExternals = false;
    $xmlAnzeige->substituteEntities = false;

    if ($xmlAnzeige->load($xmlDatei, LIBXML_NONET)) {

        $eintraege = $xmlAnzeige->getElementsByTagName("anmeldung");

        foreach ($eintraege as $eintrag) {

            $anmeldungen[] = [
                "vorname" => $eintrag->getElementsByTagName("vorname")->item(0)?->textContent ?? "",
                "nachname" => $eintrag->getElementsByTagName("nachname")->item(0)?->textContent ?? "",
                "anzahl" => $eintrag->getElementsByTagName("anzahl_personen")->item(0)?->textContent ?? ""
            ];
        }
    }
}

?>

<!DOCTYPE html>
<html lang="de">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Anmeldung Gartenbrunch 2027</title>

    <link rel="stylesheet" href="../css/style.css">

    <style>

        .anmeldebereich {
            max-width: 1000px;
            margin: 40px auto;
            display: flex;
            gap: 40px;
            flex-wrap: wrap;
        }

        .anmeldeformular {
            flex: 1;
            min-width: 280px;
        }

        .anmeldeformular label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
            color: #233d00;
        }

        .anmeldeformular input,
        .anmeldeformular select,
        .anmeldeformular textarea {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border: 1px solid #ccc;
            font-family: Calibri, sans-serif;
            font-size: 16px;
        }

        .anmeldeformular button {
            margin-top: 20px;
            padding: 12px 25px;
            background-color: #1e3a2b;
            color: white;
            border: none;
            cursor: pointer;
            font-size: 16px;
        }

        .anmeldeformular button:hover {
            background-color: #365b43;
        }

        .meldung {
            color: green;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .fehler {
            color: darkred;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .anmeldeliste {
            width: 100%;
            margin-top: 40px;
            border-collapse: collapse;
        }

        .anmeldeliste th,
        .anmeldeliste td {
            padding: 10px;
            border: 1px solid #aaa;
            text-align: left;
        }

        .anmeldeliste th {
            background-color: #1e3a2b;
            color: white;
        }

        @media screen and (max-width: 768px) {

            .anmeldebereich {
                flex-direction: column;
            }

        }

    </style>

</head>

<body>

<header>

    <nav>

        <a href="../index.html">Über uns</a>

        <a href="gaertnerei.html">Gärtnerei</a>

        <a href="gartenbrunch.html">Gartenbrunch</a>

        <a href="muttertagsbrunch_2027.php">Anmeldung</a>

    </nav>

</header>


<main>

    <h1>Anmeldung zum Gartenbrunch</h1>

    <div class="anmeldebereich">

        <div class="anmeldeformular">

            <h3>Nächster Event:</h3>

            <h2>Muttertagsbrunch 2027</h2>

            <?php if ($meldung !== ""): ?>

                <p class="meldung">
                    <?= htmlspecialchars($meldung, ENT_QUOTES, 'UTF-8') ?>
                </p>

            <?php endif; ?>


            <?php if ($fehler !== ""): ?>

                <p class="fehler">
                    <?= htmlspecialchars($fehler, ENT_QUOTES, 'UTF-8') ?>
                </p>

            <?php endif; ?>


            <form method="POST"
                  action="muttertagsbrunch_2027.php">

                <label for="vorname">Vorname</label>

                <input type="text"
                       id="vorname"
                       name="vorname"
                       required>


                <label for="nachname">Nachname</label>

                <input type="text"
                       id="nachname"
                       name="nachname"
                       required>


                <label for="mailadresse">Mailadresse</label>

                <input type="email"
                       id="mailadresse"
                       name="mailadresse"
                       required>


                <label for="mobile">Mobile</label>

                <input type="tel"
                       id="mobile"
                       name="mobile"
                       required>


                <label for="anzahl_personen">
                    Anzahl Personen
                </label>

                <select id="anzahl_personen"
                        name="anzahl_personen"
                        required>

                    <option value="">Bitte auswählen</option>

                    <?php for ($i = 1; $i <= 10; $i++): ?>

                        <option value="<?= $i ?>">
                            <?= $i ?> <?= $i === 1 ? "Person" : "Personen" ?>
                        </option>

                    <?php endfor; ?>

                </select>


                <label for="bemerkungen">
                    Bemerkungen
                </label>

                <textarea id="bemerkungen"
                          name="bemerkungen"
                          rows="4"></textarea>


                <button type="submit">
                    Anmeldung absenden
                </button>

            </form>

        </div>

    </div>


    <h2>Bereits eingegangene Anmeldungen</h2>

    <?php if (count($anmeldungen) > 0): ?>

        <table class="anmeldeliste">

            <tr>
                <th>Vorname</th>
                <th>Nachname</th>
                <th>Anzahl Personen</th>
            </tr>

            <?php foreach ($anmeldungen as $eintrag): ?>

                <tr>

                    <td>
                        <?= htmlspecialchars($eintrag["vorname"], ENT_QUOTES, 'UTF-8') ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($eintrag["nachname"], ENT_QUOTES, 'UTF-8') ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($eintrag["anzahl"], ENT_QUOTES, 'UTF-8') ?>
                    </td>

                </tr>

            <?php endforeach; ?>

        </table>

    <?php else: ?>

        <p>Es sind noch keine Anmeldungen vorhanden.</p>

    <?php endif; ?>

</main>


<footer>

    <div class="footer-left">
        <p>Impressum</p>
    </div>

    <div class="footer-center">
        <p>© 2026 Sarah Heers, Laura Reusser</p>
    </div>

    <div class="footer-right">

        <p>
            Kontakt:
            <a href="mailto:reusser.laura@gmail.com">
                reusser.laura@gmail.com
            </a>
        </p>

    </div>

</footer>

</body>

</html>
