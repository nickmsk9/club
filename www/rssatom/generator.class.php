<?php
interface FeedRenderer {
	public function generate(Channel $channel);
	public function generatorName();
}
?>