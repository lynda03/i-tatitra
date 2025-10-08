<?php
// Téléchargement de templates pour l'import de questions

$format = $_GET['format'] ?? 'csv';

switch ($format) {
    case 'csv':
        generateCSVTemplate();
        break;
        
    case 'json':
        generateJSONTemplate();
        break;
        
    case 'xml':
        generateXMLTemplate();
        break;
        
    case 'xlsx':
        generateExcelTemplate();
        break;
        
    default:
        http_response_code(400);
        echo "Format non supporté";
}

/**
 * Template CSV
 */
function generateCSVTemplate() {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="template_questions.csv"');
    
    // BOM pour UTF-8
    echo "\xEF\xBB\xBF";
    
    $output = fopen('php://output', 'w');
    
    // En-têtes
    fputcsv($output, [
        'question',
        'type',
        'difficulty',
        'points',
        'category',
        'options',
        'correct_answer',
        'explanation',
        'media_url'
    ], ';');
    
    // Exemples
    fputcsv($output, [
        'Quelle est la capitale de la France ?',
        'qcm',
        'facile',
        '1',
        'Géographie',
        'Paris|Londres|Berlin|Madrid',
        'Paris',
        'Paris est la capitale de la France depuis des siècles.',
        ''
    ], ';');
    
    fputcsv($output, [
        'La Terre est-elle ronde ?',
        'vrai_faux',
        'facile',
        '1',
        'Sciences',
        '',
        'vrai',
        'La Terre est effectivement de forme sphérique.',
        ''
    ], ';');
    
    fputcsv($output, [
        'Combien font 2 + 2 ?',
        'reponse_courte',
        'facile',
        '1',
        'Mathématiques',
        '',
        '4',
        'Addition simple : 2 + 2 = 4',
        ''
    ], ';');
    
    fputcsv($output, [
        'Expliquez le cycle de l\'eau',
        'essay',
        'moyen',
        '5',
        'Sciences',
        '',
        '',
        'Le cycle de l\'eau comprend l\'évaporation, la condensation, les précipitations et le ruissellement.',
        'https://example.com/cycle-eau.jpg'
    ], ';');
    
    fclose($output);
}

/**
 * Template JSON
 */
function generateJSONTemplate() {
    header('Content-Type: application/json; charset=UTF-8');
    header('Content-Disposition: attachment; filename="template_questions.json"');
    
    $template = [
        [
            "question" => "Quelle est la capitale de la France ?",
            "type" => "qcm",
            "difficulty" => "facile",
            "points" => 1,
            "category" => "Géographie",
            "options" => ["Paris", "Londres", "Berlin", "Madrid"],
            "correct_answer" => "Paris",
            "explanation" => "Paris est la capitale de la France depuis des siècles.",
            "media_url" => null
        ],
        [
            "question" => "La Terre est-elle ronde ?",
            "type" => "vrai_faux",
            "difficulty" => "facile",
            "points" => 1,
            "category" => "Sciences",
            "options" => null,
            "correct_answer" => "vrai",
            "explanation" => "La Terre est effectivement de forme sphérique.",
            "media_url" => null
        ],
        [
            "question" => "Combien font 2 + 2 ?",
            "type" => "reponse_courte",
            "difficulty" => "facile",
            "points" => 1,
            "category" => "Mathématiques",
            "options" => null,
            "correct_answer" => "4",
            "explanation" => "Addition simple : 2 + 2 = 4",
            "media_url" => null
        ],
        [
            "question" => "Expliquez le cycle de l'eau",
            "type" => "essay",
            "difficulty" => "moyen",
            "points" => 5,
            "category" => "Sciences",
            "options" => null,
            "correct_answer" => null,
            "explanation" => "Le cycle de l'eau comprend l'évaporation, la condensation, les précipitations et le ruissellement.",
            "media_url" => "https://example.com/cycle-eau.jpg"
        ]
    ];
    
    echo json_encode($template, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}

/**
 * Template XML
 */
function generateXMLTemplate() {
    header('Content-Type: text/xml; charset=UTF-8');
    header('Content-Disposition: attachment; filename="template_questions.xml"');
    
    echo '<?xml version="1.0" encoding="UTF-8"?>';
    ?>
<questions>
    <question>
        <question>Quelle est la capitale de la France ?</question>
        <type>qcm</type>
        <difficulty>facile</difficulty>
        <points>1</points>
        <category>Géographie</category>
        <options>
            <option>Paris</option>
            <option>Londres</option>
            <option>Berlin</option>
            <option>Madrid</option>
        </options>
        <correct_answer>Paris</correct_answer>
        <explanation>Paris est la capitale de la France depuis des siècles.</explanation>
        <media_url></media_url>
    </question>
    
    <question>
        <question>La Terre est-elle ronde ?</question>
        <type>vrai_faux</type>
        <difficulty>facile</difficulty>
        <points>1</points>
        <category>Sciences</category>
        <correct_answer>vrai</correct_answer>
        <explanation>La Terre est effectivement de forme sphérique.</explanation>
    </question>
    
    <question>
        <question>Combien font 2 + 2 ?</question>
        <type>reponse_courte</type>
        <difficulty>facile</difficulty>
        <points>1</points>
        <category>Mathématiques</category>
        <correct_answer>4</correct_answer>
        <explanation>Addition simple : 2 + 2 = 4</explanation>
    </question>
    
    <question>
        <question>Expliquez le cycle de l'eau</question>
        <type>essay</type>
        <difficulty>moyen</difficulty>
        <points>5</points>
        <category>Sciences</category>
        <explanation>Le cycle de l'eau comprend l'évaporation, la condensation, les précipitations et le ruissellement.</explanation>
        <media_url>https://example.com/cycle-eau.jpg</media_url>
    </question>
</questions>
    <?php
}

/**
 * Template Excel (HTML table)
 */
function generateExcelTemplate() {
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="template_questions.xls"');
    
    ?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        table { border-collapse: collapse; }
        th { background-color: #4CAF50; color: white; font-weight: bold; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .example { background-color: #f9f9f9; }
    </style>
</head>
<body>
    <h2>Template d'import de questions</h2>
    <p>Remplissez le tableau ci-dessous avec vos questions. Les colonnes marquées d'un * sont obligatoires.</p>
    
    <table>
        <thead>
            <tr>
                <th>question *</th>
                <th>type *</th>
                <th>difficulty *</th>
                <th>points</th>
                <th>category</th>
                <th>options (séparer par |)</th>
                <th>correct_answer *</th>
                <th>explanation</th>
                <th>media_url</th>
            </tr>
        </thead>
        <tbody>
            <tr class="example">
                <td>Quelle est la capitale de la France ?</td>
                <td>qcm</td>
                <td>facile</td>
                <td>1</td>
                <td>Géographie</td>
                <td>Paris|Londres|Berlin|Madrid</td>
                <td>Paris</td>
                <td>Paris est la capitale de la France depuis des siècles.</td>
                <td></td>
            </tr>
            <tr class="example">
                <td>La Terre est-elle ronde ?</td>
                <td>vrai_faux</td>
                <td>facile</td>
                <td>1</td>
                <td>Sciences</td>
                <td></td>
                <td>vrai</td>
                <td>La Terre est effectivement de forme sphérique.</td>
                <td></td>
            </tr>
            <tr class="example">
                <td>Combien font 2 + 2 ?</td>
                <td>reponse_courte</td>
                <td>facile</td>
                <td>1</td>
                <td>Mathématiques</td>
                <td></td>
                <td>4</td>
                <td>Addition simple : 2 + 2 = 4</td>
                <td></td>
            </tr>
            <tr class="example">
                <td>Expliquez le cycle de l'eau</td>
                <td>essay</td>
                <td>moyen</td>
                <td>5</td>
                <td>Sciences</td>
                <td></td>
                <td></td>
                <td>Le cycle de l'eau comprend l'évaporation, la condensation...</td>
                <td>https://example.com/cycle-eau.jpg</td>
            </tr>
        </tbody>
    </table>
    
    <br>
    <h3>Instructions:</h3>
    <ul>
        <li><strong>Types acceptés:</strong> qcm, vrai_faux, reponse_courte, essay</li>
        <li><strong>Difficultés:</strong> facile, moyen, difficile, expert</li>
        <li><strong>Pour QCM:</strong> Listez les options séparées par | et indiquez la bonne réponse dans correct_answer</li>
        <li><strong>Pour Vrai/Faux:</strong> Utilisez "vrai" ou "faux" comme réponse</li>
    </ul>
</body>
</html>
    <?php
}
