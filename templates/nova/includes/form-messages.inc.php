<?php

    // JSON for the dialogs, HTML when $data['renderhtml'] is set
    function showResults(Dto_FormResult $result, ?array $data = null)
    {
        if ($result->isSubmitted()) {
            if (isset($data['renderhtml'])) {
                renderResultMessagesHtml($result);
            } else {
                echo $result->toJSON();
            } // else

            return true;
        } // if

        // Not submitted: empty lists for the JS to fill
        echo "<ul class='formerrors'></ul><ul class='forminformation'></ul>";

        return false;
    } // showResults

    function renderResultMessagesHtml(Dto_FormResult $result)
    {
        echo PHP_EOL.'<ul class="formerrors">'.PHP_EOL;
        // Shown inline (escaped) instead of as alert() pop-ups
        foreach ($result->getErrors() as $formError) {
            echo '<li>'.htmlspecialchars((string) $formError, ENT_QUOTES, 'UTF-8').'</li>'.PHP_EOL;
        } // foreach
        echo '</ul>'.PHP_EOL;

        echo PHP_EOL.'<ul class="forminformation">'.PHP_EOL;
        foreach ($result->getInfo() as $formInfo) {
            echo '<li>'.htmlspecialchars((string) $formInfo, ENT_QUOTES, 'UTF-8').'</li>'.PHP_EOL;
        } // foreach
        echo '</ul>'.PHP_EOL;
    } // renderResultMessagesHtml()
