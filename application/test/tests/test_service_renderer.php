<?php
/*
 * Copyright 2026 Florian "Bluewind" Pritz <bluewind@server-speed.net>
 *
 * Licensed under AGPLv3
 * (see COPYING for full license text)
 *
 */

namespace test\tests;

class test_service_renderer extends \test\Test {

	private $userCounter = 0;

	public function __construct()
	{
		parent::__construct();
		$this->startServer(23208);
	}

	private function createUser()
	{
		$this->userCounter++;

		$CI =& get_instance();
		$CI->load->model("muser");
		$CI->muser->add_user("rendertestuser{$this->userCounter}", "testpass{$this->userCounter}",
			"rendertestuser{$this->userCounter}@testsuite.local", NULL);
		return $CI->db->insert_id();
	}

	private function uploadMarkdown($content, $filename)
	{
		$CI =& get_instance();
		$CI->load->model("mfile");

		$userid = $this->createUser();
		$id = $CI->mfile->new_id(6, 8);
		\service\files::add_file_data($userid, $id, $content, $filename);

		return $id;
	}

	public function test_render_markdown()
	{
		$id = $this->uploadMarkdown("# Hello\n\nThis is *rendered* markdown.\n", "test.md");

		$reply = $this->SendHTTPRequest("GET", "$this->server_url/$id/rmd");

		$this->t->like($reply, '/<div class="code content table markdownrender">/', "markdown rendering was used");
		$this->t->like($reply, '/<h1>Hello<\/h1>/', "heading was rendered as HTML");
		$this->t->like($reply, '/<em>rendered<\/em>/', "emphasis was rendered as HTML");
	}

	public function test_render_markdown_setext_headers()
	{
		$id = $this->uploadMarkdown("Title\n=====\n\nSubtitle\n--------\n", "test.md");

		$reply = $this->SendHTTPRequest("GET", "$this->server_url/$id/rmd");

		$this->t->like($reply, '/<h1>Title<\/h1>/', "setext h1 was rendered as HTML");
		$this->t->like($reply, '/<h2>Subtitle<\/h2>/', "setext h2 was rendered as HTML");
	}

	public function test_render_markdown_table()
	{
		$id = $this->uploadMarkdown("| a | b |\n|---|---|\n| 1 | 2 |\n", "test.md");

		$reply = $this->SendHTTPRequest("GET", "$this->server_url/$id/rmd");

		$this->t->like($reply, '/<table>/', "table was rendered as HTML");
	}

	public function cleanup()
	{
	}
}
