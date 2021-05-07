<?php
class Af_Youtube_Thumb extends Plugin {
	private $host;

	function about() {
		return array(null,
			"Show Youtube videos as clickable thumbnails",
			"fox");
	}

	function init($host) {
		$this->host = $host;

		$host->add_hook($host::HOOK_RENDER_ENCLOSURE, $this);
		$host->add_hook($host::HOOK_RENDER_ARTICLE, $this);
		$host->add_hook($host::HOOK_RENDER_ARTICLE_CDM, $this);
	}

	function get_css() {
		return file_get_contents(__DIR__ . "/init.css");
	}

	function url_to_youtube_vid($url) {
		$url = str_replace("youtube.com", "youtube-nocookie.com", $url);

		$regexps = [
			"/\/\/www\.youtube-nocookie\.com\/v\/([\w-]+)/",
			"/\/\/www\.youtube-nocookie\.com\/embed\/([\w-]+)/",
			"/\/\/www\.youtube-nocookie\.com\/watch?v=([\w-]+)/",
			"/\/\/youtu.be\/([\w-]+)/",
		];

		foreach ($regexps as $re) {
			$matches = [];

			if (preg_match($re, $url, $matches)) {
				return $matches[1];
			}
		}

		return false;
	}

	function hook_render_enclosure($entry, $hide_images) {

		$url = $entry["content_url"];

		if ($vid_id = $this->url_to_youtube_vid($url)) {

			$thumb_url = htmlspecialchars("https://img.youtube.com/vi/$vid_id/hqdefault.jpg");
			$url = htmlspecialchars($url);

			return "<a target='_blank' rel='noopener noreferrer' href=\"$url\" title=\"".$this->__("Click to open video")."\">
				<div class='youtube-thumb'>
					<img class='thumbnail' src=\"$thumb_url\" referrerpolicy='no-referrer'>
					<div class='watermark'></div>
				</div>
			</a>";
		}
	}

	function hook_render_article($article) {
		return $this->hook_render_article_cdm($article);
	}

	/* function hook_render_article_api($row) {
		$article = isset($row['headline']) ? $row['headline'] : $row['article'];

		return $this->hook_render_article_cdm($article, true);
	} */

	function hook_render_article_cdm($article, $api_mode = false) {
		$doc = new DOMDocument();
		$need_saving = false;

		if (!empty($article["content"]) && @$doc->loadHTML($article["content"])) {
			$xpath = new DOMXPath($doc);
			$iframes = $xpath->query("//iframe[@src]");

			foreach ($iframes as $iframe) {
				$url = $iframe->getAttribute("src");

				if ($vid_id = $this->url_to_youtube_vid($url)) {
					$thumb_url = htmlspecialchars("https://img.youtube.com/vi/$vid_id/hqdefault.jpg");

					$img = $doc->createElement("img");
					$img->setAttribute("src", $thumb_url);

					$watermark = $doc->createElement("div");
					$watermark->setAttribute("class", "watermark");

					$div = $doc->createElement("div");
					$div->setAttribute("class", "youtube-thumb");

					$div->appendChild($img);
					$div->appendChild($watermark);

					$a = $doc->createElement("a");
					$a->setAttribute("target", "_blank");
					$a->setAttribute("href", $url);

					$a->appendChild($div);

					$parent = $iframe->parentNode;

					if ($parent->getAttribute("class") == "embed-responsive")
						$parent->setAttribute("class", "");

					$parent->replaceChild($a, $iframe);

					$need_saving = true;
				}
			}
		}

		if ($need_saving) $article["content"] = $doc->saveXML();

		return $article;
	}


	function api_version() {
		return 2;
	}

}
