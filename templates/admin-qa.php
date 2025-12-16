<?php
/**
 * Admin Q&A management template
 *
 * @package Askany
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// $qa_pairs variable is passed from the render_qa_page method
?>
<div class="wrap askany-qa-management">
    <h1><?php esc_html_e('Q&A Management', 'askany'); ?></h1>
    
    <div class="card">
        <h2><?php esc_html_e('Add New Q&A Pair', 'askany'); ?></h2>
        <form id="askany-qa-form" method="post">
            <input type="hidden" id="qa-id" name="qa-id" value="0">
            
            <div class="form-field">
                <label for="qa-question"><?php esc_html_e('Question', 'askany'); ?></label>
                <input type="text" id="qa-question" name="qa-question" required>
                <p class="description"><?php esc_html_e('Enter the question that users might ask.', 'askany'); ?></p>
            </div>
            
            <div class="form-field">
                <label for="qa-answer"><?php esc_html_e('Answer', 'askany'); ?></label>
                <textarea id="qa-answer" name="qa-answer" rows="5" required></textarea>
                <p class="description"><?php esc_html_e('Enter the answer that should be provided for this question.', 'askany'); ?></p>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="button button-primary" id="qa-submit">
                    <?php esc_html_e('Add Q&A Pair', 'askany'); ?>
                </button>
                <button type="button" class="button" id="qa-cancel" style="display:none;">
                    <?php esc_html_e('Cancel', 'askany'); ?>
                </button>
            </div>
        </form>
    </div>
    
    <div class="card">
        <h2><?php esc_html_e('Q&A Pairs', 'askany'); ?></h2>
        
        <?php if (empty($qa_pairs)) : ?>
            <p><?php esc_html_e('No Q&A pairs have been added yet.', 'askany'); ?></p>
        <?php else : ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Question', 'askany'); ?></th>
                        <th><?php esc_html_e('Answer', 'askany'); ?></th>
                        <th><?php esc_html_e('Created', 'askany'); ?></th>
                        <th><?php esc_html_e('Actions', 'askany'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($qa_pairs as $qa_pair) : ?>
                        <tr data-id="<?php echo esc_attr($qa_pair->id); ?>">
                            <td>
                                <?php echo esc_html($qa_pair->question); ?>
                            </td>
                            <td>
                                <?php echo wp_kses_post(wpautop(substr($qa_pair->answer, 0, 100) . (strlen($qa_pair->answer) > 100 ? '...' : ''))); ?>
                            </td>
                            <td>
                                <?php echo esc_html(date_i18n(get_option('date_format'), strtotime($qa_pair->created_at))); ?>
                            </td>
                            <td>
                                <button type="button" class="button button-small edit-qa" data-id="<?php echo esc_attr($qa_pair->id); ?>">
                                    <?php esc_html_e('Edit', 'askany'); ?>
                                </button>
                                <button type="button" class="button button-small button-link-delete delete-qa" data-id="<?php echo esc_attr($qa_pair->id); ?>">
                                    <?php esc_html_e('Delete', 'askany'); ?>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>