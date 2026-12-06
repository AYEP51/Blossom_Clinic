import tempfile
import unittest
from pathlib import Path

from outbox import Outbox
from prototype_height import PrototypeHeightGate


class OfflineStationTest(unittest.TestCase):
    def test_restart_keeps_first_stable_measurement_with_its_original_qr(self):
        with tempfile.TemporaryDirectory() as folder:
            path = Path(folder) / 'pending.sqlite'
            box = Outbox(path)
            for qr in ['BC-A', 'BC-B']:
                box.put('scan', '/check-in', {'qr_code': qr})
                for height in [8, 9]:
                    box.put('vitals', '/prototype-height', {'qr_code': qr, 'object_height_cm': height})
            box.db.close()
            box = Outbox(path)
            box.reject_scan('BC-A')
            self.assertEqual(box.first('vitals')[2], {'qr_code': 'BC-B', 'object_height_cm': 8})
            box.acknowledge(box.first('scan')[0])
            self.assertIsNone(box.first('scan'))
            self.assertIsNotNone(box.first('vitals'))
            box.db.close()

    def test_station_tracks_a_more_distant_empty_surface_during_check_in(self):
        gate = PrototypeHeightGate()
        gate.select('BC-A')
        for distance in [11] * 4 + [24] * 4 + [14] * 4:
            result = gate.feed({'distance_cm': distance, 'prototype_mode': True})
        self.assertEqual(result, {'object_height_cm': 10.0})
