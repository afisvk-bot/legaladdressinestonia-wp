<?php
$id = 5185; $p = get_post( $id );
echo "title: ", $p->post_title, "\nslug: ", $p->post_name, "\nlen: ", strlen( $p->post_content ), "\nexcerpt: ", $p->post_excerpt, "\n";
$t = get_post_thumbnail_id( $id ); echo "thumb: $t ", $t ? get_attached_file( $t ) : '', " exists=", $t && file_exists( get_attached_file( $t ) ) ? 'yes' : 'no', " url=", $t ? wp_get_attachment_url( $t ) : '', "\n";
echo "rm title: ", get_post_meta( $id, 'rank_math_title', true ), "\nrm desc: ", get_post_meta( $id, 'rank_math_description', true ), "\nrm kw: ", get_post_meta( $id, 'rank_math_focus_keyword', true ), "\n";
echo "author: ", $p->post_author, " cats: ", implode( ',', wp_get_post_categories( $id ) ), "\n";
preg_match_all( '#<img[^>]+src="([^"]+)"#', $p->post_content, $m ); echo "imgs in content: ", implode( ' ', $m[1] ), "\n";
preg_match_all( '#href="([^"]+)"#', $p->post_content, $m ); echo "links: ", implode( ' ', array_unique( $m[1] ) ), "\n";
echo "meta keys: ", implode( ',', array_keys( get_post_meta( $id ) ) ), "\n";
// recent attachments with missing files
$miss = 0; $tot = 0; $ex = array();
foreach ( get_posts( array( 'post_type' => 'attachment', 'numberposts' => 400, 'post_status' => 'inherit', 'orderby' => 'date', 'order' => 'DESC' ) ) as $a ) { $tot++; $f = get_attached_file( $a->ID ); if ( ! file_exists( $f ) ) { $miss++; if ( count( $ex ) < 15 ) $ex[] = $a->ID . ' ' . $a->post_date . ' ' . basename( $f ); } }
echo "attachments checked $tot, missing files $miss\n", implode( "\n", $ex ), "\n";
echo "=== content\n", $p->post_content;
