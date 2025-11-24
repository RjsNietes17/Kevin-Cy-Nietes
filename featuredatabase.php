<?php
/**
 * Sample FeatureDatabase
 *
 * This file provides a minimal, self-contained example showing how to:
 * - connect to a MySQL (or SQLite) database using PDO
 * - create a `features` table
 * - insert sample rows
 * - fetch rows and print them
 *
 * Usage (CLI):
 *  php featuredatabase.php
 *
 * Notes:
 * - Update the DSN/credentials in the `$config` array for your environment.
 * - The code will attempt to use SQLite in a temporary file if no MySQL
 *   credentials are provided.
 */

class FeatureDatabase
{
	private \PDO $pdo;

	public function __construct(array $config = [])
	{
		if (!empty($config['dsn'])) {
			$dsn = $config['dsn'];
			$user = $config['user'] ?? null;
			$pass = $config['pass'] ?? null;
			$opts = $config['options'] ?? [];
			$this->pdo = new \PDO($dsn, $user, $pass, $opts);
		} else {
			// Fallback: use a temporary SQLite database for the sample
			$tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'feature_sample.sqlite';
			$this->pdo = new \PDO('sqlite:' . $tmp);
		}

		// Use exceptions for errors
		$this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
	}

	public function createTable(): void
	{
		$sql = "CREATE TABLE IF NOT EXISTS features (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			name TEXT NOT NULL,
			description TEXT DEFAULT ''
		)";

		$this->pdo->exec($sql);
	}

	public function insertFeature(string $name, string $description = ''): int
	{
		$stmt = $this->pdo->prepare('INSERT INTO features (name, description) VALUES (:name, :description)');
		$stmt->execute([':name' => $name, ':description' => $description]);
		return (int)$this->pdo->lastInsertId();
	}

	public function getAllFeatures(): array
	{
		$stmt = $this->pdo->query('SELECT id, name, description FROM features ORDER BY id');
		return $stmt->fetchAll(\PDO::FETCH_ASSOC);
	}
}

// If run directly, demonstrate basic usage
if (php_sapi_name() === 'cli' && realpath($argv[0]) === __FILE__) {
	echo "Running sample FeatureDatabase script...\n";

	// Example config: provide MySQL/MariaDB DSN here if you want
	$config = [
		// 'dsn' => 'mysql:host=127.0.0.1;dbname=testdb;charset=utf8mb4',
		// 'user' => 'dbuser',
		// 'pass' => 'dbpass',
		// 'options' => [PDO::ATTR_PERSISTENT => true],
	];

	try {
		$db = new FeatureDatabase($config);
		$db->createTable();

		// Insert sample rows
		$id1 = $db->insertFeature('User Profiles', 'Stores user profile fields and settings');
		$id2 = $db->insertFeature('Search', 'Full-text search across items');

		echo "Inserted features: $id1, $id2\n\n";

		$rows = $db->getAllFeatures();
		foreach ($rows as $row) {
			echo sprintf("%d: %s — %s\n", $row['id'], $row['name'], $row['description']);
		}
	} catch (\Throwable $e) {
		fwrite(STDERR, "Error: " . $e->getMessage() . "\n");
		exit(1);
	}
}

// End of sample

?>
