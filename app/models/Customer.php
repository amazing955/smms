<?php
class Customer
{
	private $storageFile;
	private $data = [];

	public function __construct($storageFile = null)
	{
		if ($storageFile === null) {
			$storageFile = __DIR__ . '/../../storage/customers.json';
		}
		$this->storageFile = $storageFile;
		$this->load();
	}

	private function load()
	{
		if (!file_exists($this->storageFile)) {
			$this->data = [];
			return;
		}
		$json = file_get_contents($this->storageFile);
		$this->data = json_decode($json, true) ?: [];
	}

	private function save()
	{
		if (!is_dir(dirname($this->storageFile))) {
			mkdir(dirname($this->storageFile), 0755, true);
		}
		file_put_contents($this->storageFile, json_encode($this->data, JSON_PRETTY_PRINT));
	}

	public function createCustomer($id, $name, $contact = '')
	{
		if (isset($this->data[$id])) {
			return $this->data[$id];
		}
		$this->data[$id] = [
			'id' => $id,
			'name' => $name,
			'contact' => $contact,
			'purchases' => [], // timestamps of purchases
			'points' => 0,
			'discount' => 0, // percent
			'created_at' => date('c')
		];
		$this->save();
		return $this->data[$id];
	}

	public function getCustomer($id)
	{
		return $this->data[$id] ?? null;
	}

	// Add a purchase for a customer. $amount is optional and can be used to award points.
	public function addPurchase($id, $amount = 0)
	{
		if (!isset($this->data[$id])) {
			// create a minimal record if missing
			$this->createCustomer($id, $id, '');
		}

		$now = time();
		$this->data[$id]['purchases'][] = $now;

		// Award points: default 1 point per purchase, plus 1 point per 10 currency units if amount provided
		$pointsEarned = 1;
		if ($amount > 0) {
			$pointsEarned += floor($amount / 10);
		}
		$this->data[$id]['points'] += $pointsEarned;

		// Recalculate monthly purchases and discount
		$monthlyCount = $this->calculateMonthlyPurchases($id);
		if ($monthlyCount > 10) {
			// Customer bought more than ten times in the last 30 days → grant discount
			// You may adjust the discount policy here. We'll set a 10% discount.
			$this->data[$id]['discount'] = 10;
		} else {
			$this->data[$id]['discount'] = 0;
		}

		$this->save();
		return $this->data[$id];
	}

	// Count purchases in the last 30 days (approx. 30*24*60*60 seconds)
	public function calculateMonthlyPurchases($id)
	{
		if (!isset($this->data[$id])) {
			return 0;
		}
		$threshold = time() - (30 * 24 * 60 * 60);
		$count = 0;
		foreach ($this->data[$id]['purchases'] as $ts) {
			if ($ts >= $threshold) {
				$count++;
			}
		}
		return $count;
	}

	public function getDiscount($id)
	{
		return $this->data[$id]['discount'] ?? 0;
	}

	// Convenience: set or reset points/discount manually
	public function setPoints($id, $points)
	{
		if (!isset($this->data[$id])) return false;
		$this->data[$id]['points'] = (int)$points;
		$this->save();
		return true;
	}

	public function setDiscount($id, $percent)
	{
		if (!isset($this->data[$id])) return false;
		$this->data[$id]['discount'] = (int)$percent;
		$this->save();
		return true;
	}
}

?>
