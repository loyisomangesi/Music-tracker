<?php
session_start();
$message = '';
$message_type = '';

// File to store project data
$data_file = 'projects_data.txt';

// Load existing projects
$projects = [];
if (file_exists($data_file)) {
    $content = file_get_contents($data_file);
    if ($content) {
        $projects = unserialize($content);
    }
}

// Function to calculate average time per track
function calculateAverageTime($total_hours, $tracks_recorded) {
    if ($tracks_recorded <= 0) {
        return 0;
    }
    return $total_hours / $tracks_recorded;
}

// Function to calculate required recording speed
function calculateRequiredSpeed($target_hours, $total_tracks, $tracks_recorded, $hours_spent) {
    $remaining_tracks = $total_tracks - $tracks_recorded;
    $remaining_hours = $target_hours - $hours_spent;
    
    if ($remaining_tracks <= 0 || $remaining_hours <= 0) {
        return 0;
    }
    
    return $remaining_hours / $remaining_tracks;
}

// Function to format project details for display
function formatProjectDetails($project) {
    $html = "<div class='project-card'>";
    $html .= "<h3>🎵 " . htmlspecialchars($project['project_name']) . "</h3>";
    $html .= "<p><strong>📅 Date:</strong> " . $project['date'] . "</p>";
    $html .= "<p><strong>🎚️ Total Tracks:</strong> " . $project['total_tracks'] . "</p>";
    $html .= "<p><strong>✅ Tracks Recorded:</strong> " . $project['tracks_recorded'] . "</p>";
    $html .= "<p><strong>⏱️ Hours Spent:</strong> " . $project['hours_spent'] . " hours</p>";
    $html .= "<p><strong>🎯 Target Hours:</strong> " . $project['target_hours'] . " hours</p>";
    $html .= "<p><strong>📊 Average Time/Track:</strong> " . number_format($project['avg_time'], 2) . " hours</p>";
    $html .= "<p><strong>⚡ Required Speed:</strong> " . number_format($project['required_speed'], 2) . " hours/track</p>";
    
    // Progress bar
    $progress_percent = ($project['tracks_recorded'] / $project['total_tracks']) * 100;
    $html .= "<div class='progress-bar'>";
    $html .= "<div class='progress-fill' style='width: {$progress_percent}%;'>{$progress_percent}% Complete</div>";
    $html .= "</div>";
    
    // Status message
    if ($project['required_speed'] > 0 && $project['required_speed'] > $project['avg_time']) {
        $html .= "<p class='warning'>⚠️ Need to work faster! Required speed: " . number_format($project['required_speed'], 2) . " hours/track</p>";
    } elseif ($project['required_speed'] > 0) {
        $html .= "<p class='success'>✅ On track! Keep up the good work!</p>";
    }
    
    // Track notes
    if (!empty($project['track_notes'])) {
        $html .= "<div class='track-notes'>";
        $html .= "<strong>📝 Track Notes:</strong><br>";
        foreach ($project['track_notes'] as $track_num => $note) {
            if ($note) {
                $html .= "Track " . $track_num . ": " . htmlspecialchars($note) . "<br>";
            }
        }
        $html .= "</div>";
    }
    
    $html .= "<div class='project-actions'>";
    $html .= "<button onclick='editProject(" . json_encode($project) . ")' class='btn-edit'>✏️ Edit</button> ";
    $html .= "<button onclick='deleteProject(\"" . $project['project_name'] . "\")' class='btn-delete'>🗑️ Delete</button>";
    $html .= "</div>";
    $html .= "</div>";
    
    return $html;
}

// Function to save project data
function saveProjectsToFile($projects, $filename) {
    $data = serialize($projects);
    return file_put_contents($filename, $data);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['save_project'])) {
        // Validate inputs
        $errors = [];
        
        $project_name = trim($_POST['project_name']);
        if (empty($project_name)) {
            $errors[] = "Project name is required!";
        }
        
        $total_tracks = (int)$_POST['total_tracks'];
        if ($total_tracks <= 0) {
            $errors[] = "Total tracks must be a positive number!";
        }
        
        $tracks_recorded = (int)$_POST['tracks_recorded'];
        if ($tracks_recorded < 0 || $tracks_recorded > $total_tracks) {
            $errors[] = "Tracks recorded must be between 0 and total tracks!";
        }
        
        $hours_spent = (float)$_POST['hours_spent'];
        if ($hours_spent < 0) {
            $errors[] = "Hours spent must be a positive number!";
        }
        
        $target_hours = (float)$_POST['target_hours'];
        if ($target_hours <= 0) {
            $errors[] = "Target hours must be a positive number!";
        }
        
        // Process track notes
        $track_notes = [];
        for ($i = 1; $i <= $total_tracks; $i++) {
            $track_notes[$i] = isset($_POST["track_note_$i"]) ? $_POST["track_note_$i"] : "";
        }
        
        if (empty($errors)) {
            $avg_time = calculateAverageTime($hours_spent, $tracks_recorded);
            $required_speed = calculateRequiredSpeed($target_hours, $total_tracks, $tracks_recorded, $hours_spent);
            
            $project = [
                'project_name' => $project_name,
                'date' => date('Y-m-d H:i:s'),
                'total_tracks' => $total_tracks,
                'tracks_recorded' => $tracks_recorded,
                'hours_spent' => $hours_spent,
                'target_hours' => $target_hours,
                'avg_time' => $avg_time,
                'required_speed' => $required_speed,
                'track_notes' => $track_notes
            ];
            
            // Check if editing existing project
            if (isset($_POST['edit_mode']) && $_POST['edit_mode'] == 'true' && isset($_POST['original_name'])) {
                $original_name = $_POST['original_name'];
                foreach ($projects as $key => $p) {
                    if ($p['project_name'] == $original_name) {
                        $projects[$key] = $project;
                        break;
                    }
                }
                $message = "Project updated successfully!";
                $message_type = "success";
            } else {
                // Check for duplicate project name
                $exists = false;
                foreach ($projects as $p) {
                    if ($p['project_name'] == $project_name) {
                        $exists = true;
                        break;
                    }
                }
                if ($exists) {
                    $message = "Error: A project with this name already exists!";
                    $message_type = "error";
                } else {
                    $projects[] = $project;
                    $message = "Project saved successfully!";
                    $message_type = "success";
                }
            }
            
            if (empty($message) || $message_type != "error") {
                if (saveProjectsToFile($projects, $data_file)) {
                    if (!isset($message)) $message = "Project saved successfully!";
                } else {
                    $message = "Error: Could not save to file!";
                    $message_type = "error";
                }
            }
        } else {
            $message = implode("<br>", $errors);
            $message_type = "error";
        }
    }
    
    // Handle delete
    if (isset($_POST['delete_project'])) {
        $project_name = $_POST['project_name'];
        foreach ($projects as $key => $project) {
            if ($project['project_name'] == $project_name) {
                unset($projects[$key]);
                break;
            }
        }
        $projects = array_values($projects);
        saveProjectsToFile($projects, $data_file);
        $message = "Project deleted successfully!";
        $message_type = "success";
    }
    
    // Handle export
    if (isset($_POST['export_projects'])) {
        header('Content-Type: text/plain');
        header('Content-Disposition: attachment; filename="projects_export.txt"');
        echo serialize($projects);
        exit;
    }
}

// Handle file upload
if (isset($_FILES['project_file']) && $_FILES['project_file']['error'] == 0) {
    $uploaded_file = $_FILES['project_file']['tmp_name'];
    $content = file_get_contents($uploaded_file);
    if ($content) {
        $uploaded_projects = unserialize($content);
        if (is_array($uploaded_projects)) {
            $projects = $uploaded_projects;
            saveProjectsToFile($projects, $data_file);
            $message = "Projects loaded from file successfully!";
            $message_type = "success";
        } else {
            $message = "Invalid file format!";
            $message_type = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Music Producer Project Tracker</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        
        .content {
            padding: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        
        .form-group input, .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #1e3c72;
        }
        
        button {
            background: #1e3c72;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
            margin-right: 10px;
        }
        
        button:hover {
            background: #2a5298;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .projects-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        
        .project-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            transition: transform 0.3s;
            border-left: 4px solid #1e3c72;
        }
        
        .project-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .project-card h3 {
            color: #1e3c72;
            margin-bottom: 15px;
        }
        
        .project-card p {
            margin: 8px 0;
            color: #555;
        }
        
        .progress-bar {
            width: 100%;
            background: #e0e0e0;
            border-radius: 10px;
            overflow: hidden;
            height: 25px;
            margin: 15px 0;
        }
        
        .progress-fill {
            background: linear-gradient(90deg, #1e3c72, #2a5298);
            height: 100%;
            transition: width 0.3s;
            text-align: center;
            color: white;
            font-size: 12px;
            line-height: 25px;
        }
        
        .track-notes {
            background: white;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            font-size: 14px;
            border-left: 3px solid #1e3c72;
        }
        
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .warning {
            color: #856404;
            background: #fff3cd;
            padding: 8px;
            border-radius: 5px;
            margin-top: 10px;
        }
        
        .success {
            color: #155724;
            background: #d4edda;
            padding: 8px;
            border-radius: 5px;
            margin-top: 10px;
        }
        
        .btn-edit, .btn-delete {
            padding: 8px 15px;
            margin: 5px 5px 0 0;
            font-size: 14px;
        }
        
        .btn-edit {
            background: #ffc107;
            color: #333;
        }
        
        .btn-delete {
            background: #dc3545;
        }
        
        .file-upload {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            border: 2px dashed #1e3c72;
        }
        
        .section-title {
            margin: 20px 0;
            color: #333;
            border-bottom: 2px solid #1e3c72;
            padding-bottom: 10px;
        }
        
        .track-notes-section {
            margin-top: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .track-note-input {
            margin-bottom: 10px;
        }
        
        .track-note-input label {
            display: inline-block;
            width: 80px;
            font-weight: normal;
        }
        
        .track-note-input input {
            width: calc(100% - 90px);
            display: inline-block;
        }
        
        .project-actions {
            margin-top: 15px;
        }
        
        @media (max-width: 768px) {
            .projects-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>🎵 Music Producer Project Tracker</h1>
            <p>Track your album progress, calculate recording speeds, and manage multiple projects</p>
        </header>
        
        <div class="content">
            <?php if ($message): ?>
                <div class="message <?php echo $message_type; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <!-- File Upload Section -->
            <div class="file-upload">
                <h3>📁 Import/Export Projects</h3>
                <form method="POST" enctype="multipart/form-data" style="display: inline-block;">
                    <input type="file" name="project_file" accept=".txt">
                    <button type="submit">📂 Load Projects</button>
                </form>
                <form method="POST" style="display: inline-block;">
                    <button type="submit" name="export_projects" class="btn-secondary">💾 Export Projects</button>
                </form>
                <p style="font-size: 12px; margin-top: 10px; color: #666;">Export saves all projects to a file. Load to restore previous backups.</p>
            </div>
            
            <!-- New Project Form -->
            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 30px;">
                <h2>➕ Add New Project</h2>
                <form method="POST" id="projectForm">
                    <input type="hidden" name="edit_mode" id="edit_mode" value="false">
                    <input type="hidden" name="original_name" id="original_name">
                    
                    <div class="form-group">
                        <label>Project Name *</label>
                        <input type="text" name="project_name" id="project_name" required placeholder="e.g., Summer Album 2024">
                    </div>
                    
                    <div class="form-group">
                        <label>Total Tracks Planned *</label>
                        <input type="number" name="total_tracks" id="total_tracks" required min="1" onchange="updateTrackNotes()">
                    </div>
                    
                    <div class="form-group">
                        <label>Tracks Already Recorded *</label>
                        <input type="number" name="tracks_recorded" id="tracks_recorded" required min="0">
                    </div>
                    
                    <div class="form-group">
                        <label>Total Studio Hours Spent *</label>
                        <input type="number" name="hours_spent" id="hours_spent" required min="0" step="0.5">
                    </div>
                    
                    <div class="form-group">
                        <label>Target Time to Complete (hours) *</label>
                        <input type="number" name="target_hours" id="target_hours" required min="1" step="0.5">
                    </div>
                    
                    <div id="trackNotesContainer" class="track-notes-section">
                        <h3>📝 Track Notes (Optional)</h3>
                        <div id="trackNotesList"></div>
                    </div>
                    
                    <button type="submit" name="save_project" id="submitBtn">💾 Save Project</button>
                    <button type="button" onclick="resetForm()" class="btn-secondary">🔄 Reset</button>
                </form>
            </div>
            
            <!-- Projects List -->
            <h2 class="section-title">📀 Your Projects</h2>
            <?php if (count($projects) > 0): ?>
                <div class="projects-grid">
                    <?php foreach ($projects as $project): ?>
                        <?php echo formatProjectDetails($project); ?>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p style="text-align: center; padding: 40px; color: #666;">🎤 No projects yet. Add your first project above!</p>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function updateTrackNotes() {
            const totalTracks = document.getElementById('total_tracks').value;
            const container = document.getElementById('trackNotesList');
            
            if (totalTracks && totalTracks > 0) {
                let html = '';
                for (let i = 1; i <= totalTracks; i++) {
                    html += `
                        <div class="track-note-input">
                            <label>🎵 Track ${i}:</label>
                            <input type="text" name="track_note_${i}" placeholder="Recording notes for track ${i}...">
                        </div>
                    `;
                }
                container.innerHTML = html;
            } else {
                container.innerHTML = '';
            }
        }
        
        function editProject(project) {
            document.getElementById('edit_mode').value = 'true';
            document.getElementById('original_name').value = project.project_name;
            document.getElementById('project_name').value = project.project_name;
            document.getElementById('total_tracks').value = project.total_tracks;
            document.getElementById('tracks_recorded').value = project.tracks_recorded;
            document.getElementById('hours_spent').value = project.hours_spent;
            document.getElementById('target_hours').value = project.target_hours;
            
            updateTrackNotes();
            
            setTimeout(() => {
                for (let i = 1; i <= project.total_tracks; i++) {
                    const noteInput = document.querySelector(`input[name="track_note_${i}"]`);
                    if (noteInput && project.track_notes[i]) {
                        noteInput.value = project.track_notes[i];
                    }
                }
            }, 100);
            
            document.getElementById('submitBtn').textContent = '✏️ Update Project';
            document.getElementById('projectForm').scrollIntoView({ behavior: 'smooth' });
        }
        
        function deleteProject(projectName) {
            if (confirm(`Are you sure you want to delete "${projectName}"?`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="delete_project" value="1">
                    <input type="hidden" name="project_name" value="${projectName}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function resetForm() {
            document.getElementById('edit_mode').value = 'false';
            document.getElementById('original_name').value = '';
            document.getElementById('projectForm').reset();
            document.getElementById('trackNotesList').innerHTML = '';
            document.getElementById('submitBtn').textContent = '💾 Save Project';
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            const totalTracksField = document.getElementById('total_tracks');
            if (totalTracksField && totalTracksField.value) {
                updateTrackNotes();
            }
        });
    </script>
</body>
</html>