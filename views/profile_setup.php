<?php
$user = require_auth();
$profile = profile_for_user((int) $user['id']) ?? [];
$photos = profile_photos_for_user((int) $user['id']);
$answers = [];
foreach (prompt_answers_for_user((int) $user['id']) as $row) {
    $answers[$row['prompt']] = $row['answer'];
}
$oldProfileSetup = $_SESSION['profile_setup_old'] ?? null;
if (is_array($oldProfileSetup)) {
    $profile = array_merge($profile, [
        'name' => $oldProfileSetup['name'] ?? '',
        'date_of_birth' => $oldProfileSetup['date_of_birth'] ?? '',
        'gender' => $oldProfileSetup['gender'] ?? '',
        'city' => $oldProfileSetup['city'] ?? '',
        'bio' => $oldProfileSetup['bio'] ?? '',
        'distance_km' => $oldProfileSetup['distance_km'] ?? 25,
        'dating_intention' => $oldProfileSetup['dating_intention'] ?? '',
        'interests_json' => json_encode((array) ($oldProfileSetup['interests'] ?? [])),
    ]);
    $answers = array_merge($answers, (array) ($oldProfileSetup['prompts'] ?? []));
    unset($_SESSION['profile_setup_old']);
}

$interestOptions = ['Coffee', 'Live music', 'Fitness', 'Books', 'Films', 'Food', 'Travel', 'Art', 'Startups', 'Outdoors', 'Gaming', 'Wellness'];
$selectedInterests = json_list($profile['interests_json'] ?? null);
$promptOptions = [
    'My perfect Sunday is...',
    'I will fall for you if...',
    'Green flag I look for...',
    'Together we could...',
];
$strength = profile_strength((int) $user['id']);
?>
<section class="stack-page">
    <div class="section-heading">
        <p class="eyebrow">Profile setup</p>
        <h1>Make it feel like you.</h1>
        <p>Vibely is 18+ only. Add the details that help real people connect with you.</p>
    </div>

    <div class="onboarding-progress" aria-label="Profile setup progress">
        <span class="active"></span>
        <span class="active"></span>
        <span class="active"></span>
        <span class="active"></span>
        <span></span>
        <span></span>
    </div>

    <div class="profile-strength-card">
        <div class="strength-ring" style="--strength: <?= h((string) $strength['score']) ?>%">
            <span><?= h((string) $strength['score']) ?>%</span>
        </div>
        <div>
            <p class="eyebrow">Profile strength</p>
            <h2><?= $strength['score'] >= 80 ? 'Launch-ready profile' : 'A little more signal helps' ?></h2>
            <p><?= h($strength['tips'] ? implode(' / ', array_slice($strength['tips'], 0, 3)) : 'Your profile has the essentials covered.') ?></p>
        </div>
    </div>

    <form method="post" enctype="multipart/form-data" class="form-panel">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_profile">

        <div class="form-grid two setup-step-card">
            <div class="field-label">
                <span>Name and birthday</span>
                <small>18+ only</small>
            </div>
            <label>
                <span>Name</span>
                <input name="name" value="<?= h($profile['name'] ?? '') ?>" required placeholder="Aarav">
            </label>
            <label>
                <span>Date of birth</span>
                <input type="date" name="date_of_birth" value="<?= h($profile['date_of_birth'] ?? '') ?>" required>
            </label>
            <label>
                <span>Gender</span>
                <select name="gender" required>
                    <option value="">Choose</option>
                    <?php foreach (['Woman', 'Man', 'Non-binary', 'Prefer to self-describe'] as $gender): ?>
                        <option value="<?= h($gender) ?>" <?= selected($profile['gender'] ?? '', $gender) ?>><?= h($gender) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>City</span>
                <input name="city" value="<?= h($profile['city'] ?? '') ?>" required placeholder="Mumbai">
            </label>
            <p class="form-note">This helps us show people near you.</p>
            <label>
                <span>Bio</span>
                <textarea name="bio" rows="3" maxlength="500" placeholder="A little context, not a life story"><?= h($profile['bio'] ?? '') ?></textarea>
            </label>
            <label>
                <span>Discovery distance</span>
                <input type="number" min="1" max="150" name="distance_km" value="<?= h((string) ($profile['distance_km'] ?? 25)) ?>">
            </label>
            <label>
                <span>Dating intention</span>
                <select name="dating_intention" required>
                    <option value="">Choose</option>
                    <?php foreach (['Serious relationship', 'Meaningful dating', 'Friendship first', 'Still figuring it out', 'Long-term relationship', 'Life partner', 'Intentional dating', 'Open to exploring'] as $intent): ?>
                        <option value="<?= h($intent) ?>" <?= selected($profile['dating_intention'] ?? '', $intent) ?>><?= h($intent) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <div class="field-block setup-step-card">
            <div class="field-label">
                <span>Interests</span>
                <small>Choose at least two.</small>
            </div>
            <div class="chip-grid">
                <?php foreach ($interestOptions as $interest): ?>
                    <label class="choice-chip">
                        <input type="checkbox" name="interests[]" value="<?= h($interest) ?>" <?= checked_array($selectedInterests, $interest) ?>>
                        <span><?= h($interest) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="field-block setup-step-card photo-builder-card">
            <div class="field-label">
                <span>Photos</span>
                <small>Minimum 2. Recommended 4.</small>
            </div>
            <p class="form-note">Clear photos help real people connect with you.</p>
            <input class="file-input" type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp" data-preview="photo-preview">
            <div class="photo-strip" id="photo-preview">
                <?php foreach ($photos as $photo): ?>
                    <div class="photo-review-item">
                        <img src="<?= h(upload_url($photo['path'])) ?>" alt="Profile photo">
                        <span class="inline-badge"><?= h(ucfirst($photo['moderation_status'] ?? 'pending')) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="field-block setup-step-card">
            <div class="field-label">
                <span>Answer 3 prompts</span>
                <small>Short, specific answers work best.</small>
            </div>
            <div class="prompt-grid">
                <?php foreach ($promptOptions as $prompt): ?>
                    <label>
                        <span><?= h($prompt) ?></span>
                        <textarea name="prompts[<?= h($prompt) ?>]" rows="3" placeholder="Write a real answer"><?= h($answers[$prompt] ?? '') ?></textarea>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <button class="button primary full" type="submit">Save and continue</button>
    </form>
</section>
