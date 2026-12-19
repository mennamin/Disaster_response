<?php


class Incident extends model
{
    public static $types = array('Fire', 'Car accident', 'Burglary', 'Medical emergency', 'Flood', 'Building collapse', 'Other');
    public static $severities = array('critical', 'high', 'medium', 'low');
    public static $statuses = array('open', 'assigned', 'resolved', 'closed');

    
    const SELECT = "SELECT incidents.*, CONCAT_WS(' ', users.FirstName, users.LastName) AS reporter_name
                    FROM incidents LEFT JOIN users ON users.ID = incidents.reporter_id ";

    
    const ORDER = " ORDER BY (incidents.status IN ('open', 'assigned')) DESC,
                    FIELD(incidents.severity, 'critical', 'high', 'medium', 'low'),
                    incidents.id DESC";

    public $id;
    public $reporterId;
    public $reporterName = 'Unknown';
    public $type;
    public $location;
    public $severity = 'low';
    public $status = 'open';
    public $note = '';
    public $injured = null;      
    public $dead = null;         
    public $description;
    public $departmentId = null;
    public $createdAt;

    
    public static function fromRow($row)
    {
        $incident = new Incident();
        $incident->id = (int)$row['id'];
        $incident->reporterId = (int)$row['reporter_id'];
        $incident->type = $row['type'];
        $incident->location = $row['location'];
        $incident->severity = $row['severity'];
        $incident->status = $row['status'];
        $incident->note = $row['note'];
        $incident->description = $row['description'];
        $incident->createdAt = $row['created_at'];

        if (isset($row['reporter_name']) && $row['reporter_name'] != '') {
            $incident->reporterName = $row['reporter_name'];
        }
        if ($row['injured'] !== null) {
            $incident->injured = (int)$row['injured'];
        }
        if ($row['dead'] !== null) {
            $incident->dead = (int)$row['dead'];
        }
        if ($row['department_id'] !== null) {
            $incident->departmentId = (int)$row['department_id'];
        }
        return $incident;
    }

    
    public function isActive()
    {
        return $this->status == 'open' || $this->status == 'assigned';
    }

    
    public function toArray()
    {
        $injured = 'unknown';
        if ($this->injured !== null) {
            $injured = $this->injured;
        }
        $dead = 'unknown';
        if ($this->dead !== null) {
            $dead = $this->dead;
        }

        return array(
            'id' => $this->id,
            'reporter_id' => $this->reporterId,
            'reporter_name' => $this->reporterName,
            'type' => $this->type,
            'location' => $this->location,
            'severity' => $this->severity,
            'status' => $this->status,
            'note' => $this->note,
            'injured' => $injured,
            'dead' => $dead,
            'description' => $this->description,
            'department_id' => $this->departmentId,
            'time' => date('H:i', strtotime($this->createdAt)),
            'created_at' => $this->createdAt
        );
    }

    

    private static function fail($message)
    {
        return array('ok' => false, 'error' => $message);
    }

    
    private static function readCount($value)
    {
        if ($value === 'unknown') {
            return null;
        }
        if (!is_numeric($value) || $value < 0) {
            return false;
        }
        return (int)$value;
    }

    
    public static function report($data, $reporterId)
    {
        $type = '';
        if (isset($data['type'])) { $type = $data['type']; }
        $location = '';
        if (isset($data['location'])) { $location = trim($data['location']); }
        $severity = '';
        if (isset($data['severity'])) { $severity = $data['severity']; }
        $injured = 'unknown';
        if (isset($data['injured'])) { $injured = $data['injured']; }
        $dead = 'unknown';
        if (isset($data['dead'])) { $dead = $data['dead']; }
        $description = '';
        if (isset($data['description'])) { $description = trim($data['description']); }

        if (!in_array($type, Incident::$types)) {
            return Incident::fail('Please choose the type of disaster.');
        }
        if ($location == '') {
            return Incident::fail('Please write the location.');
        }
        if (!in_array($severity, Incident::$severities)) {
            return Incident::fail('Please choose how critical it is.');
        }
        $injuredCount = Incident::readCount($injured);
        if ($injuredCount === false) {
            return Incident::fail('The number of injured people must be 0 or more, or unknown.');
        }
        $deadCount = Incident::readCount($dead);
        if ($deadCount === false) {
            return Incident::fail('The number of dead people must be 0 or more, or unknown.');
        }
        if ($description == '') {
            return Incident::fail('Please describe what happened.');
        }

        $incident = new Incident();
        $incident->reporterId = (int)$reporterId;
        $incident->type = $type;
        $incident->location = substr($location, 0, 255);
        $incident->severity = $severity;
        $incident->status = 'open';
        $incident->injured = $injuredCount;
        $incident->dead = $deadCount;
        $incident->description = substr($description, 0, 1000);

        Incident::create($incident);
        return array('ok' => true);
    }

    
    public static function updateIncident($id, $severity, $status, $note)
    {
        if (!in_array($severity, Incident::$severities) || !in_array($status, Incident::$statuses)) {
            return Incident::fail('Invalid severity or status.');
        }
        if (!Incident::findById($id)) {
            return Incident::fail('Incident not found.');
        }
        $note = substr(trim($note), 0, 200);
        Incident::update($id, $severity, $status, $note);
        return array('ok' => true);
    }

    
    public static function assignToDepartment($incidentId, $departmentId)
    {
        $incident = Incident::findById($incidentId);
        if (!$incident) {
            return Incident::fail('Incident not found.');
        }
        if (!$incident->isActive()) {
            return Incident::fail('This incident is already finished.');
        }
        if (!Department::findById($departmentId)) {
            return Incident::fail('Department not found.');
        }
        Incident::assignDepartment($incidentId, $departmentId);
        return array('ok' => true);
    }

    
    public static function reporterStats($reporterId)
    {
        return array(
            'submitted' => Incident::countAll($reporterId),
            'waiting' => Incident::countByStatus(array('open'), $reporterId),
            'being_handled' => Incident::countByStatus(array('assigned'), $reporterId),
            'finished' => Incident::countByStatus(array('resolved', 'closed'), $reporterId)
        );
    }

    public static function managerStats()
    {
        return array(
            'active' => Incident::countByStatus(array('open', 'assigned')),
            'critical' => Incident::countCriticalActive(),
            'not_assigned' => Incident::countByStatus(array('open'))
        );
    }

    public static function departmentStats()
    {
        return array(
            'assigned' => Incident::countByStatus(array('assigned')),
            'resolved' => Incident::countByStatus(array('resolved', 'closed'))
        );
    }

    public static function adminStats()
    {
        return array(
            'total' => Incident::countAll(),
            'active' => Incident::countByStatus(array('open', 'assigned')),
            'critical' => Incident::countCriticalActive()
        );
    }

    
    private static function rows($sql, $values = array())
    {
        $db = new database();
        $result = $db->query($sql, $values, 'assoc');
        if ($result === false) {
            return array();
        }
        return $result;
    }

    
    private static function makeList($rows)
    {
        $list = array();
        foreach ($rows as $row) {
            $list[] = Incident::fromRow($row);
        }
        return $list;
    }

    
    public static function create($incident)
    {
        Incident::rows('INSERT INTO incidents (reporter_id, type, location, severity, status, note, injured, dead, description)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', array(
            $incident->reporterId,
            $incident->type,
            $incident->location,
            $incident->severity,
            $incident->status,
            $incident->note,
            $incident->injured,
            $incident->dead,
            $incident->description
        ));
    }

    public static function findById($id)
    {
        $rows = Incident::rows(Incident::SELECT . 'WHERE incidents.id = ?', array((int)$id));
        if (count($rows) == 0) {
            return null;
        }
        return Incident::fromRow($rows[0]);
    }

    public static function findAll()
    {
        return Incident::makeList(Incident::rows(Incident::SELECT . Incident::ORDER));
    }

    public static function findByReporter($reporterId)
    {
        return Incident::makeList(Incident::rows(Incident::SELECT . 'WHERE incidents.reporter_id = ?' . Incident::ORDER, array((int)$reporterId)));
    }

    public static function findByStatus($status)
    {
        return Incident::makeList(Incident::rows(Incident::SELECT . 'WHERE incidents.status = ?' . Incident::ORDER, array($status)));
    }

    public static function findByDepartment($departmentId)
    {
        return Incident::makeList(Incident::rows(Incident::SELECT . 'WHERE incidents.department_id = ?' . Incident::ORDER, array((int)$departmentId)));
    }

    
    public static function update($id, $severity, $status, $note)
    {
        Incident::rows('UPDATE incidents SET severity = ?, status = ?, note = ? WHERE id = ?', array($severity, $status, $note, (int)$id));
    }

    
    public static function assignDepartment($id, $departmentId)
    {
        Incident::rows("UPDATE incidents SET department_id = ?, status = 'assigned' WHERE id = ?", array((int)$departmentId, (int)$id));
    }

    
    private static function countOf($sql, $values = array())
    {
        $rows = Incident::rows(str_replace('COUNT(*)', 'COUNT(*) AS total', $sql), $values);
        return (int)$rows[0]['total'];
    }

    
    public static function countByStatus($statuses, $reporterId = null)
    {
        
        $marks = implode(', ', array_fill(0, count($statuses), '?'));
        $sql = 'SELECT COUNT(*) FROM incidents WHERE status IN (' . $marks . ')';
        $values = $statuses;
        if ($reporterId !== null) {
            $sql = $sql . ' AND reporter_id = ?';
            $values[] = (int)$reporterId;
        }
        return Incident::countOf($sql, $values);
    }

    public static function countAll($reporterId = null)
    {
        if ($reporterId === null) {
            return Incident::countOf('SELECT COUNT(*) FROM incidents');
        }
        return Incident::countOf('SELECT COUNT(*) FROM incidents WHERE reporter_id = ?', array((int)$reporterId));
    }

    
    public static function countCriticalActive()
    {
        return Incident::countOf("SELECT COUNT(*) FROM incidents WHERE severity = 'critical' AND status IN ('open', 'assigned')");
    }
}