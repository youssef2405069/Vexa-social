</main>
<?php if (!empty($_SESSION['user_id']) && empty($adminPage) && empty($embed)) { ?>
<dialog id="compose-modal" class="compose-modal" aria-label="Create Post"><iframe title="Create Post"></iframe></dialog>
<button type="button" class="ai-launch" aria-controls="ai-drawer" aria-expanded="false"><?php echo socialIcon('sparkles'); ?> Ask Vexa</button>
<aside id="ai-drawer" class="ai-drawer" hidden aria-label="Vexa assistant"><header><div><b>Vexa assistant</b><small>Built-in discovery guide</small></div><button type="button" class="ai-close" aria-label="Close assistant">×</button></header><iframe title="Vexa assistant conversation" data-src="<?php echo BASE_URL; ?>pages/chatbot.php?embed=1"></iframe></aside>
<?php } ?>
<footer class="footer"><div class="footer-inner"><span><span class="footer-dot"></span> vexaA</span><span>Made for every interest. &copy; <?php echo date('Y'); ?></span><a href="<?php echo BASE_URL; ?>pages/explore.php">Discover communities</a></div></footer>
</body>
</html>
