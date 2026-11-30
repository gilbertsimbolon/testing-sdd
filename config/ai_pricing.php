<?php

/*
| Cost per 1K tokens. Order matters: the first key contained in the
| lower-cased model name wins, so "-mini" variants precede their base model.
*/

return [

    'gpt-5.5-mini' => ['prompt' => 0.00025, 'completion' => 0.00100],
    'gpt-5.5' => ['prompt' => 0.00500, 'completion' => 0.01500],
    'gpt-4o-mini' => ['prompt' => 0.00015, 'completion' => 0.00060],
    'gpt-4o' => ['prompt' => 0.00250, 'completion' => 0.01000],
    'claude' => ['prompt' => 0.00300, 'completion' => 0.01500],
    'gemini' => ['prompt' => 0.00025, 'completion' => 0.00100],
    'default' => ['prompt' => 0.00100, 'completion' => 0.00300],

];
