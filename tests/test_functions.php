<?php
// Simple unit tests (Chapter 7). Run from the project folder with:
//     php tests/test_functions.php
// Add one more test for every helper function you write.
require_once __DIR__ . '/../includes/functions.php';

$passed = 0;
$failed = 0;

function check($testName, $expected, $actual) {
    global $passed, $failed;
    if ($expected === $actual) {
        echo "PASS: $testName\n";
        $passed++;
    } else {
        echo "FAIL: $testName\n  expected: " . json_encode($expected) . "\n  actual:   " . json_encode($actual) . "\n";
        $failed++;
    }
}

check("extractHashtags finds two tags", array("gaming", "ps5"), extractHashtags("I love #Gaming and #ps5 !"));
check("extractHashtags ignores duplicates", array("cars"), extractHashtags("#cars #Cars #CARS"));
check("extractHashtags with no tags", array(), extractHashtags("no tags here"));
check("e() escapes HTML", "&lt;b&gt;", e("<b>"));
check("hashtag link is created", true, strpos(showContentWithHashtags("hi #fun", 1), 'tag=fun') !== false);
check("script tag is escaped inside a post", false, strpos(showContentWithHashtags("<script>alert(1)</script>", 1), '<script>'));

echo "\nPassed: $passed  Failed: $failed\n";
