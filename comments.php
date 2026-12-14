<?php
if ( post_password_required() ) {
	return;
}

$comment_count = get_comments_number();
?>
<section id="comments" class="magazine-comments" aria-labelledby="comments-title">
	<h2 id="comments-title" class="magazine-comments-title">
		<?php esc_html_e( 'Comments', 'ranked-magazine' ); ?>
		<?php if ( $comment_count > 0 ) : ?>
			<span class="magazine-comment-count"><?php echo esc_html( number_format_i18n( $comment_count ) ); ?></span>
		<?php endif; ?>
	</h2>

	<?php if ( have_comments() ) : ?>
		<ol class="magazine-comment-list">
			<?php wp_list_comments( array( 'style' => 'ol', 'short_ping' => true, 'avatar_size' => 44 ) ); ?>
		</ol>
		<?php the_comments_pagination(); ?>
	<?php endif; ?>

	<?php if ( comments_open() ) : ?>
		<?php
		comment_form(
			array(
				'title_reply'  => __( 'Leave a comment', 'ranked-magazine' ),
				'label_submit' => __( 'Post comment', 'ranked-magazine' ),
			)
		);
		?>
	<?php elseif ( $comment_count ) : ?>
		<p class="magazine-comments-closed"><?php esc_html_e( 'Comments are closed.', 'ranked-magazine' ); ?></p>
	<?php endif; ?>
</section>
