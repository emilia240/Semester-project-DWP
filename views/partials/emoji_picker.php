<?php
/*
The little box with emojis that opens under the comment toolbar.
Needs: $panelId (the id that the emoji button points to with aria-controls).
It is hidden at first. app.js shows it when the emoji button is clicked.
Each emoji button uses data-insert to put the emoji in the comment.
Only emojis that are one single symbol (no skin colours or joined emojis), so the length count in PHP and JavaScript is the same.
*/
$emojis = [
    ['😊', 'Smiling face'],
    ['😂', 'Laughing face'],
    ['😍', 'Heart eyes'],
    ['🥰', 'Smiling face with hearts'],
    ['🤩', 'Star eyes'],
    ['😮', 'Surprised face'],
    ['😢', 'Crying face'],
    ['👏', 'Clapping hands'],
    ['🙌', 'Raised hands'],
    ['👍', 'Thumbs up'],
    ['🙏', 'Thank you hands'],
    ['💪', 'Strong arm'],
    ['✨', 'Sparkles'],
    ['🎉', 'Party popper'],
    ['🔥', 'Fire'],
    ['💜', 'Purple heart'],
    ['💛', 'Yellow heart'],
    ['💚', 'Green heart'],
    ['🧶', 'Yarn'],
    ['🧵', 'Thread'],
    ['🎨', 'Paint palette'],
    ['🏺', 'Vase'],
    ['🌸', 'Cherry blossom'],
    ['🌼', 'Daisy flower'],
    ['🍂', 'Fallen leaf'],
    ['📸', 'Camera'],
    ['🧸', 'Teddy bear'],
    ['🌈', 'Rainbow'],
];
?>
<div id="<?= e($panelId) ?>" class="mb-2 flex flex-wrap gap-1 rounded-box border border-base-300 bg-base-100 p-2 shadow-lg" role="group" aria-label="Emojis" data-emoji-panel hidden>
    <?php foreach ($emojis as $oneEmoji): ?>
        <?php
        $emojiSymbol = $oneEmoji[0];   // the emoji itself
        $emojiName   = $oneEmoji[1];   // its name, read out loud by a screen reader
        ?>
        <button type="button" class="btn btn-ghost btn-sm btn-square text-xl" data-insert="<?= e($emojiSymbol) ?>" aria-label="<?= e($emojiName) ?>"><?= e($emojiSymbol) ?></button>
    <?php endforeach; ?>
</div>
